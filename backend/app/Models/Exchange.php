<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exchange extends Model
{
    use BelongsToBranch;
    use BelongsToBusiness;

    public $incrementing = false;
    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'id', 'business_id', 'branch_id',
        'original_transaction_id', 'difference_transaction_id', 'difference_refund_id',
        'direction',
        'returned_subtotal', 'returned_discount_reversed', 'returned_tax_reversed', 'returned_total',
        'new_subtotal', 'new_tax_rate', 'new_tax_amount', 'new_total',
        'difference_amount', 'payment_method', 'currency', 'exchange_rate_used',
        'reason', 'created_by', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'returned_subtotal' => 'float',
            'returned_discount_reversed' => 'float',
            'returned_tax_reversed' => 'float',
            'returned_total' => 'float',
            'new_subtotal' => 'float',
            'new_tax_rate' => 'float',
            'new_tax_amount' => 'float',
            'new_total' => 'float',
            'difference_amount' => 'float',
            'exchange_rate_used' => 'float',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ExchangeItem::class, 'exchange_id');
    }

    public function originalTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'original_transaction_id');
    }

    public function differenceTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'difference_transaction_id');
    }

    public function differenceRefund(): BelongsTo
    {
        return $this->belongsTo(Refund::class, 'difference_refund_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'created_by');
    }
}
