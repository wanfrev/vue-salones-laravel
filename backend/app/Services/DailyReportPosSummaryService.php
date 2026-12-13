<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Refund;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Agrupa lo cobrado en el punto de venta por método de pago, con el formato que
 * espera el reporte diario, para poder llenarlo sin transcribir a mano.
 */
class DailyReportPosSummaryService
{
    /**
     * Método de cobro del POS → columna del reporte diario, por moneda.
     * Lo que no esté acá cae en "Otro" de su moneda, para que ningún cobro
     * quede fuera del total.
     */
    private const METHOD_MAP = [
        'cash'        => ['USD' => 'cash_usd',      'VES' => 'cash_bs'],
        'cash_ves'    => ['USD' => 'cash_usd',      'VES' => 'cash_bs'],
        'zelle'       => ['USD' => 'zelle_usd',     'VES' => 'transfer_bs'],
        'binance'     => ['USD' => 'binance_usd',   'VES' => 'transfer_bs'],
        'cashea'      => ['USD' => 'cashea_usd',    'VES' => 'transfer_bs'],
        'card'        => ['USD' => 'card_usd',      'VES' => 'pos_bs'],
        'gift_card'   => ['USD' => 'gift_card_usd', 'VES' => 'gift_card_usd'],
        'pago_movil'  => ['USD' => 'other_usd',     'VES' => 'pago_movil_bs'],
        'transfer'    => ['USD' => 'other_usd',     'VES' => 'transfer_bs'],
        'punto_venta' => ['USD' => 'card_usd',      'VES' => 'pos_bs'],
    ];

    private const FIELDS = [
        'pos_bs', 'pago_movil_bs', 'cash_bs', 'transfer_bs', 'other_bs',
        'cash_usd', 'zelle_usd', 'binance_usd', 'cashea_usd',
        'card_usd', 'gift_card_usd', 'other_usd',
    ];

    /**
     * @return array{fields: array<string, float>, meta: array<string, mixed>}
     */
    public function summarize(string $businessId, string $date, ?string $branchId = null): array
    {
        $business = Business::find($businessId);
        $timezone = $business?->timezone ?: 'America/Caracas';

        $cleanDate = explode('T', $date)[0];
        $startOfDay = Carbon::parse($cleanDate, $timezone)->startOfDay()->setTimezone('UTC');
        $endOfDay = Carbon::parse($cleanDate, $timezone)->endOfDay()->setTimezone('UTC');

        $query = Transaction::where('business_id', $businessId)
            ->whereBetween(
                DB::raw('COALESCE(paid_at, created_at)'),
                [$startOfDay, $endOfDay]
            );

        // Sin sucursal seleccionada se toma todo el negocio; con sucursal se
        // incluyen también las transacciones sin sucursal asignada, igual que
        // hace el listado de reportes.
        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)->orWhereNull('branch_id');
            });
        }

        $transactions = $query->with('appointment.client')->get();

        $fields = array_fill_keys(self::FIELDS, 0.0);
        $rates = [];
        $unmapped = [];
        $creditsIssued = [];

        foreach ($transactions as $tx) {
            $rate = (float) ($tx->exchange_rate_used ?: 0);
            if ($rate > 0) {
                $rates[] = $rate;
            }

            foreach ($this->splitsFor($tx, $rate) as $split) {
                if ($split['method'] === 'credito') {
                    $clientName = $tx->appointment?->client?->full_name;
                    if (!$clientName && $tx->notes && str_starts_with($tx->notes, 'Venta directa — ')) {
                        $extracted = str_replace('Venta directa — ', '', $tx->notes);
                        $extracted = preg_replace('/\s*\([\d\+\-\s]+\)$/', '', $extracted);
                        $clientName = trim($extracted);
                    }
                    if (!$clientName) {
                        $clientName = 'Cliente Desconocido';
                    }

                    $creditsIssued[] = [
                        'client_name' => $clientName,
                        'amount' => $split['amount'],
                        'currency' => $split['currency'],
                        'transaction_id' => $tx->id
                    ];
                    continue;
                }

                // Cortesía no es dinero cobrado -- a diferencia del crédito, no hay nada
                // pendiente que registrar, así que simplemente no entra al reporte diario.
                if ($split['method'] === 'cortesia') {
                    continue;
                }

                // Un descuento tampoco es dinero cobrado: baja lo que se cobra y por eso no entra a ninguna columna.
                if ($split['method'] === 'descuento') {
                    continue;
                }

                $field = self::METHOD_MAP[$split['method']][$split['currency']] ?? null;

                if ($field === null) {
                    $unmapped[$split['method']] = true;
                    $field = $split['currency'] === 'VES' ? 'other_bs' : 'other_usd';
                }

                $fields[$field] += $split['amount'];
            }
        }

        // Gift cards vendidas ese día: dinero recibido en caja (no son una transacción ni ingreso de Finanzas, que se
        // reconoce al usarlas), pero el cuadre del día tiene que contarlo en el método con que se pagó.
        $giftCardSales = 0.0;
        foreach (app(GiftCardPaymentService::class)->receipts($businessId, $startOfDay, $endOfDay, $branchId) as $receipt) {
            $rate = (float) ($receipt->exchange_rate ?: 0);
            if ($rate > 0) {
                $rates[] = $rate;
            }

            foreach ((array) $receipt->payments_breakdown as $split) {
                $method = (string) ($split['method'] ?? 'other');
                $currency = strtoupper((string) ($split['currency'] ?? '')) === 'VES' ? 'VES' : 'USD';
                $amount = $currency === 'VES' ? (float) ($split['inputAmount'] ?? 0) : (float) ($split['amount'] ?? 0);
                if ($amount <= 0) {
                    continue;
                }

                $field = self::METHOD_MAP[$method][$currency] ?? null;
                if ($field === null) {
                    $unmapped[$method] = true;
                    $field = $currency === 'VES' ? 'other_bs' : 'other_usd';
                }

                $fields[$field] += $amount;
                $giftCardSales += (float) ($split['amount'] ?? 0);
            }
        }

        // Devoluciones registradas en el día: restan del método/moneda elegido para devolver el dinero.
        $refundsTotalUsd = 0.0;
        if (Schema::hasTable('refunds')) {
            $refundQuery = Refund::where('business_id', $businessId)
                ->whereBetween('created_at', [$startOfDay, $endOfDay]);

            if ($branchId) {
                $refundQuery->where(function ($q) use ($branchId) {
                    $q->where('branch_id', $branchId)->orWhereNull('branch_id');
                });
            }

            foreach ($refundQuery->get() as $refund) {
                $currency = strtoupper((string) ($refund->currency ?? 'USD')) === 'VES' ? 'VES' : 'USD';
                $refundRate = (float) ($refund->exchange_rate_used ?: 1);
                $usdVal = (float) $refund->total_refunded;
                $amount = $currency === 'VES' ? round($usdVal * $refundRate, 2) : $usdVal;
                if ($amount <= 0) {
                    continue;
                }

                $field = self::METHOD_MAP[$refund->refund_method][$currency] ?? null;
                if ($field === null) {
                    $unmapped[$refund->refund_method] = true;
                    $field = $currency === 'VES' ? 'other_bs' : 'other_usd';
                }

                $fields[$field] -= $amount;
                $refundsTotalUsd += $usdVal;
            }
        }

        foreach ($fields as $key => $value) {
            $fields[$key] = round($value, 2);
        }

        $branch = $branchId ? \App\Models\Branch::find($branchId) : null;
        $branchRate = (float) ($branch?->ves_exchange_rate ?: 0);
        $businessRate = (float) ($business?->ves_exchange_rate ?: 0);
        $fallbackRate = $branchRate > 0 ? $branchRate : ($businessRate > 0 ? $businessRate : null);

        $dominantRate = $this->dominantRate($rates);
        $finalRate = $dominantRate ?: $fallbackRate;

        return [
            'fields' => $fields,
            'meta' => [
                'transactions' => $transactions->count(),
                // Tasa más usada del día o tasa actual del negocio
                'exchange_rate' => $finalRate ? round((float) $finalRate, 2) : null,
                'unmapped_methods' => array_keys($unmapped),
                'credits_issued' => $creditsIssued,
                // Cuánto de lo cobrado ese día (ya sumado a `fields`) viene de gift cards vendidas, en dólares.
                'gift_card_sales' => round($giftCardSales, 2),
                'refunds_total' => round($refundsTotalUsd, 2),
            ],
        ];
    }

    /**
     * Devuelve los cobros de una transacción ya repartidos por método y moneda,
     * en la moneda en que se cobró.
     *
     * El desglose del POS unas veces incluye la propina y otras no, según el
     * camino por el que se registró la venta. Para que el reporte cuadre
     * siempre, se toma la distribución por método del desglose y se escala al
     * dinero que realmente entró (`total_amount + tip_amount`): si el desglose
     * ya traía la propina el factor es 1 y nada cambia, y si no la traía, la
     * reparte entre los métodos en la misma proporción en que se cobró.
     *
     * @return array<int, array{method: string, currency: string, amount: float}>
     */
    private function splitsFor(Transaction $tx, float $rate): array
    {
        $target = round((float) $tx->total_amount + (float) $tx->tip_amount, 2);

        if ($target <= 0) {
            return [];
        }

        $breakdown = is_array($tx->payments_breakdown) ? $tx->payments_breakdown : [];
        $parsed = [];
        $totalUsdEquiv = 0.0;

        foreach ($breakdown as $split) {
            if (!is_array($split)) {
                continue;
            }

            $currency = strtoupper((string) ($split['currency'] ?? '')) === 'VES' ? 'VES' : 'USD';
            $usdEquiv = $this->usdEquivalent($split, $currency, $rate);

            if ($usdEquiv <= 0) {
                continue;
            }

            $parsed[] = [
                'method' => (string) ($split['method'] ?? $tx->method),
                'currency' => $currency,
                'usdEquiv' => $usdEquiv,
            ];
            $totalUsdEquiv += $usdEquiv;
        }

        // Sin desglose utilizable (venta de un solo método, o datos viejos):
        // todo el cobro va al método de la transacción.
        if ($totalUsdEquiv <= 0) {
            $currency = $this->currencyForMethod((string) $tx->method);

            return [[
                'method' => (string) $tx->method,
                'currency' => $currency,
                'amount' => $currency === 'VES' ? round($target * $rate, 2) : $target,
            ]];
        }

        $scale = $target / $totalUsdEquiv;
        $result = [];

        foreach ($parsed as $split) {
            $scaledUsd = $split['usdEquiv'] * $scale;

            $result[] = [
                'method' => $split['method'],
                'currency' => $split['currency'],
                'amount' => $split['currency'] === 'VES'
                    ? round($scaledUsd * $rate, 2)
                    : round($scaledUsd, 2),
            ];
        }

        return $result;
    }

    /**
     * `amount` ya viene en USD equivalente; `inputAmount` viene en la moneda
     * cobrada. Se prefiere el primero y se cae al segundo por compatibilidad.
     */
    private function usdEquivalent(array $split, string $currency, float $rate): float
    {
        $amount = (float) ($split['amount'] ?? 0);
        if ($amount > 0) {
            return $amount;
        }

        $input = (float) ($split['inputAmount'] ?? $split['input_amount'] ?? 0);
        if ($input <= 0) {
            return 0.0;
        }

        return $currency === 'VES' && $rate > 0 ? $input / $rate : $input;
    }

    private function currencyForMethod(string $method): string
    {
        return in_array($method, ['cash_ves', 'pago_movil', 'transfer', 'punto_venta'], true)
            ? 'VES'
            : 'USD';
    }

    /**
     * @param  array<int, float>  $rates
     */
    private function dominantRate(array $rates): ?float
    {
        if (empty($rates)) {
            return null;
        }

        $counts = array_count_values(array_map(fn ($r) => (string) $r, $rates));
        arsort($counts);

        return (float) array_key_first($counts);
    }
}
