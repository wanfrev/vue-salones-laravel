<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Refund extends Model
{
    use BelongsToBranch;
    use BelongsToBusiness;

    public $incrementing = false;
    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'id', 'business_id', 'branch_id', 'transaction_id',
        'reason', 'refund_method', 'currency', 'exchange_rate_used',
        'subtotal_refunded', 'discount_reversed', 'tax_reversed', 'total_refunded',
        'created_by', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'exchange_rate_used' => 'float',
            'subtotal_refunded' => 'float',
            'discount_reversed' => 'float',
            'tax_reversed' => 'float',
            'total_refunded' => 'float',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(RefundItem::class, 'refund_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'created_by');
    }
}
