<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToBusiness;

class Transaction extends Model
{
    use BelongsToBranch;
    use BelongsToBusiness;

    public $incrementing = false;
    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'id', 'business_id', 'branch_id', 'appointment_id', 'employee_id',
        'total_amount', 'local_amount', 'employee_amount', 'assistant_amount',
        'local_percentage', 'employee_percentage', 'assistant_percentage',
        'method', 'exchange_rate_used', 'payments_breakdown', 'tip_amount', 'tip_currency',
        'subtotal_amount', 'discount_type', 'discount_value', 'discount_amount', 'tax_rate', 'tax_amount',
        'created_by', 'notes', 'paid_at', 'receipt_code',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'float',
            'local_amount' => 'float',
            'employee_amount' => 'float',
            'assistant_amount' => 'float',
            'tip_amount' => 'float',
            'exchange_rate_used' => 'float',
            'subtotal_amount' => 'float',
            'discount_value' => 'float',
            'discount_amount' => 'float',
            'tax_rate' => 'float',
            'tax_amount' => 'float',
            'payments_breakdown' => 'json',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * The employee this transaction's own `employee_id` points to — set directly on standalone
     * transactions with no appointment (e.g. recordStandaloneTip), where `appointment->employeeProfile`
     * doesn't exist to fall back on.
     */
    public function employeeProfile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'employee_id');
    }

    /** Quien cobró/registró este pago en el POS (para el cuadre por persona) — distinto de
     *  employee_id, que es quien prestó el servicio. */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'created_by');
    }
}
