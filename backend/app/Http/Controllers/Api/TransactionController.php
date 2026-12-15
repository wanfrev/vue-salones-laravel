<?php

namespace App\Http\Controllers\Api;

use App\Events\EntityChanged;
use App\Models\InventoryMovement;
use App\Models\Transaction;
use App\Models\TransactionAuditLog;
use App\Services\FinancialSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionController
{
    public function __construct(
        private FinancialSummaryService $financialService,
        private \App\Services\InventoryService $inventoryService,
    ) {}

    private function resolveBusinessId(Request $request): ?string
    {
        $fromProfile = $request->user()?->profile?->business_id;
        if ($fromProfile) {
            return $fromProfile;
        }
        $raw = $request->query('business_id');
        if ($raw && preg_match('/eq\.(.+)/', $raw, $m)) {
            return $m[1];
        }
        return $raw ?: null;
    }

    public function index(Request $request): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) {
            return response()->json([]);
        }

        $query = \App\Models\Transaction::where('business_id', $businessId);

        if ($request->has('appointment_id')) {
            $rawApptId = $request->input('appointment_id') ?? $request->get('appointment_id');
            if (is_array($rawApptId)) {
                $cleanIds = array_values(array_filter(array_map(
                    fn ($v) => preg_replace('/^(eq|neq|in)\./i', '', trim((string) $v)),
                    $rawApptId
                )));
                $query->whereIn('appointment_id', $cleanIds);
            } elseif (is_string($rawApptId)) {
                $clean = preg_replace('/^(eq|neq)\./i', '', trim($rawApptId));
                if (preg_match('/^in\.\((.*)\)$/i', $clean, $m)) {
                    $ids = array_values(array_filter(array_map('trim', explode(',', $m[1]))));
                    $query->whereIn('appointment_id', $ids);
                } else {
                    $query->where('appointment_id', $clean);
                }
            }
        }

        return response()->json($query->orderByDesc('paid_at')->get());
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);

        $data = $request->validate([
            'total_amount' => 'required|numeric|min:0',
            'method' => 'sometimes|string|max:50',
            'notes' => 'nullable|string|max:500',
            'exchange_rate_used' => 'nullable|numeric|min:0',
            'payments_breakdown' => 'nullable|array',
            'tip_amount' => 'nullable|numeric|min:0',
            'paid_at' => 'nullable|date',
            'employee_percentage' => 'nullable|numeric|min:0|max:100',
            // No forma parte del modelo Transaction -- se guarda aparte en el log, ver abajo.
            'reason' => 'nullable|string|max:500',
        ]);
        $reason = $data['reason'] ?? null;
        unset($data['reason']);

        $tx = Transaction::where('business_id', $businessId)->find($id);
        if (!$tx) {
            return response()->json(['message' => 'Transacción no encontrada.'], 404);
        }

        // Antes de tocar nada: para poder mostrar después "así se veía este cobro antes de la
        // corrección" sin depender de que nadie haya escrito un motivo.
        $beforeSnapshot = $tx->toArray();

        $newTotal = $data['total_amount'];
        $oldTotal = (float) $tx->total_amount;

        if (array_key_exists('employee_percentage', $data) && $data['employee_percentage'] !== null) {
            // Recalcular manualmente la comision de un cobro ya hecho -- p.ej. una venta a
            // credito cuyo % vigente al momento de pagar resulto ser el equivocado y ya no hay
            // forma de "reabrir" el cobro para rehacerlo. Reemplaza employee_amount directamente
            // en vez de escalarlo junto con el monto total (rama de abajo).
            $data['employee_percentage'] = round((float) $data['employee_percentage'], 2);
            $data['employee_amount'] = round($newTotal * $data['employee_percentage'] / 100, 2);
            $assistantAmount = (float) $tx->assistant_amount;
            $data['local_amount'] = round($newTotal - $data['employee_amount'] - $assistantAmount, 2);
        } elseif ($oldTotal > 0 && abs($newTotal - $oldTotal) > 0.001) {
            $ratio = $newTotal / $oldTotal;
            $data['local_amount'] = round((float) $tx->local_amount * $ratio, 2);
            $data['employee_amount'] = round((float) $tx->employee_amount * $ratio, 2);
            $data['assistant_amount'] = round((float) $tx->assistant_amount * $ratio, 2);
            $sum = $data['local_amount'] + $data['employee_amount'] + $data['assistant_amount'];
            $diff = round($newTotal - $sum, 2);
            $data['local_amount'] = round($data['local_amount'] + $diff, 2);
        }

        $tx->update($data);
        $fresh = $tx->fresh();

        TransactionAuditLog::create([
            'id' => Str::uuid()->toString(),
            'business_id' => $businessId,
            'transaction_id' => $id,
            'branch_id' => $fresh->branch_id,
            'action' => 'updated',
            'performed_by' => $request->user()?->id,
            'reason' => $reason,
            'before_snapshot' => $beforeSnapshot,
            'after_snapshot' => $fresh->toArray(),
        ]);

        EntityChanged::safe($businessId, 'transaction', 'updated', $id);

        return response()->json($fresh);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        $reason = $request->input('reason');
        $reason = is_string($reason) ? mb_substr(trim($reason), 0, 500) : null;

        $tx = Transaction::where('business_id', $businessId)->find($id);
        if (!$tx) {
            return response()->json(['message' => 'Transacción no encontrada.'], 404);
        }

        // Antes de borrar nada: es la única foto que va a quedar de este cobro una vez que la
        // fila ya no exista.
        $beforeSnapshot = $tx->toArray();

        DB::transaction(function () use ($tx, $businessId, $beforeSnapshot, $reason, $request) {
            $revertMovements = function ($movements) use ($businessId) {
                foreach ($movements as $movement) {
                    $this->inventoryService->adjust([
                        'product_id' => $movement->product_id,
                        'variant_id' => $movement->variant_id,
                        'quantity' => abs($movement->quantity),
                        'location_id' => $movement->location_id,
                        'branch_id' => $movement->branch_id,
                        'unit_cost' => $movement->unit_cost,
                        'reference_type' => 'correction',
                        'reference_id' => $movement->id,
                        'notes' => 'Corrección de venta eliminada',
                    ], $businessId, request()->user()->id);

                    $movement->delete();
                }
            };

            if ($tx->appointment_id) {
                // El estado de pago de la cita se recalcula DESPUÉS de borrar (más abajo) con los cobros que quedan.
                // Se bloquea la cita primero: si llegan juntos dos borrados de la misma cita (p. ej. un crédito y su
                // abono), el segundo espera al primero y recalcula viendo que ya no existe. Sin esto, cada uno veía al
                // otro como "todavía cobrado" y la cita quedaba pagada sin ningún cobro.
                \App\Models\Appointment::where('id', $tx->appointment_id)->lockForUpdate()->first(['id']);

                // Productos vendidos junto con la cita (PosService::processSale) quedan con
                // reference_type='appointment' y reference_id=appointment_id, no el id de esta
                // transaccion (asi los lee getProductSales() para el reporte de ventas) -- por
                // eso antes se saltaban aqui por completo. Solo se revierten si esta es la UNICA
                // transaccion de la cita: si quedan otras (p.ej. un credito con su abono aparte),
                // no hay forma segura de saber si esos productos pertenecen a la que se esta
                // borrando o a la que sigue en pie, asi que se deja para revision manual.
                $otherTransactionsExist = \App\Models\Transaction::where('business_id', $businessId)
                    ->where('appointment_id', $tx->appointment_id)
                    ->where('id', '!=', $tx->id)
                    ->exists();

                if (!$otherTransactionsExist) {
                    $revertMovements(InventoryMovement::where('business_id', $businessId)
                        ->where('reference_type', 'appointment')
                        ->where('reference_id', $tx->appointment_id)
                        ->get());
                }
            } else {
                // Revert inventory movements for direct sales
                $revertMovements(InventoryMovement::where('business_id', $businessId)
                    ->where('reference_type', 'direct')
                    ->where('reference_id', $tx->id)
                    ->get());
            }

            TransactionAuditLog::create([
                'id' => Str::uuid()->toString(),
                'business_id' => $businessId,
                'transaction_id' => $tx->id,
                'branch_id' => $tx->branch_id,
                'action' => 'deleted',
                'performed_by' => $request->user()?->id,
                'reason' => $reason,
                'before_snapshot' => $beforeSnapshot,
                'after_snapshot' => null,
            ]);

            $tx->delete();

            if ($tx->appointment_id) {
                $this->refreshAppointmentPaymentStatus($tx->appointment_id);
            }
        });

        EntityChanged::safe($businessId, 'transaction', 'deleted', $id);

        return response()->json(null, 204);
    }

    /**
     * Estado de pago de una cita según los cobros que le quedan, con la misma regla de PosService::processSale: sin
     * cobros, «unpaid»; con cobros que cubren el precio, «paid»; si no, «partial». Antes, borrar CUALQUIER cobro la
     * dejaba «unpaid» aunque quedaran otros válidos (p. ej. al quitar un cobro duplicado), y volvía a aparecer pendiente.
     */
    private function refreshAppointmentPaymentStatus(string $appointmentId): void
    {
        $appointment = \App\Models\Appointment::with('service')->find($appointmentId);
        if (!$appointment) {
            return;
        }

        $paid = (float) Transaction::where('appointment_id', $appointmentId)->sum('total_amount');
        $hasFullMethod = Transaction::where('appointment_id', $appointmentId)
            ->whereIn('method', ['cortesia', 'cashea'])
            ->exists();
        $price = (float) ($appointment->price_override ?? $appointment->service?->price ?? 0);

        $status = $hasFullMethod
            ? 'paid'
            : ($paid <= 0 ? 'unpaid' : ($paid >= $price - 0.005 ? 'paid' : 'partial'));

        $appointment->update(['payment_status' => $status, 'updated_at' => now()]);
    }

    /**
     * Historial de correcciones y eliminaciones de cobros -- quién, cuándo, y qué aspecto tenía
     * antes. Igual que "Cobros por Persona" en Reportes, es información de supervisión: solo
     * admin/superadmin, no un encargado o cajero (ver BankController::ensureStrictAdmin() para
     * el mismo criterio ya usado en Finanzas > Bancos).
     */
    public function auditLogs(Request $request): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) return response()->json([]);

        $role = $request->user()?->profile?->role;
        if (!in_array($role, ['admin', 'superadmin'], true)) {
            return response()->json(['error' => ['message' => 'No autorizado.']], 403);
        }

        $validated = $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
            'branch_id' => 'nullable|string',
        ]);

        $query = TransactionAuditLog::where('business_id', $businessId)
            ->whereBetween('created_at', [$validated['start'] . ' 00:00:00', $validated['end'] . ' 23:59:59']);

        if (!empty($validated['branch_id'])) {
            $query->where(function ($q) use ($validated) {
                $q->whereNull('branch_id')->orWhere('branch_id', $validated['branch_id']);
            });
        }

        $logs = $query->with('performedBy:id,full_name')->orderByDesc('created_at')->get();

        // Resuelve el nombre del cliente de una sola pasada (evita N+1) -- el snapshot solo
        // guarda appointment_id, no el nombre, porque ese pudo cambiar desde entonces.
        $appointmentIds = $logs
            ->map(fn ($log) => $log->before_snapshot['appointment_id'] ?? null)
            ->filter()
            ->unique()
            ->values();

        $appointments = $appointmentIds->isNotEmpty()
            ? \App\Models\Appointment::whereIn('id', $appointmentIds)->with('client:id,full_name')->get()->keyBy('id')
            : collect();

        return response()->json($logs->map(function (TransactionAuditLog $log) use ($appointments) {
            $appointmentId = $log->before_snapshot['appointment_id'] ?? null;
            $appointment = $appointmentId ? $appointments->get($appointmentId) : null;

            return [
                'id' => $log->id,
                'transaction_id' => $log->transaction_id,
                'action' => $log->action,
                'performed_by' => $log->performedBy?->full_name ?? 'Desconocido',
                'reason' => $log->reason,
                'client_name' => $appointment?->client?->full_name,
                'before' => [
                    'method' => $log->before_snapshot['method'] ?? null,
                    'total_amount' => $log->before_snapshot['total_amount'] ?? null,
                    'notes' => $log->before_snapshot['notes'] ?? null,
                ],
                'after' => $log->after_snapshot ? [
                    'method' => $log->after_snapshot['method'] ?? null,
                    'total_amount' => $log->after_snapshot['total_amount'] ?? null,
                    'notes' => $log->after_snapshot['notes'] ?? null,
                ] : null,
                'created_at' => $log->created_at,
            ];
        }));
    }
}
