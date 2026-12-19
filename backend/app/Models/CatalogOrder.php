<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogOrder extends Model
{
    use BelongsToBranch;
    use BelongsToBusiness;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'business_id', 'branch_id', 'order_code', 'status', 'stock_reserved',
        'customer_name', 'customer_phone', 'delivery_type', 'delivery_address',
        'payment_method_hint', 'notes',
        'subtotal_amount', 'tax_rate', 'tax_amount', 'total_amount', 'exchange_rate_used',
        'transaction_id', 'client_id', 'confirmed_by',
        'confirmed_at', 'completed_at', 'cancelled_at', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'stock_reserved' => 'boolean',
            'subtotal_amount' => 'float',
            'tax_rate' => 'float',
            'tax_amount' => 'float',
            'total_amount' => 'float',
            'exchange_rate_used' => 'float',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(CatalogOrderItem::class, 'order_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'confirmed_by');
    }
}
