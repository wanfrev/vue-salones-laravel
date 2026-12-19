<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToBusiness;

class Product extends Model
{
    use BelongsToBranch;
    use BelongsToBusiness;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'products';

    protected $fillable = [
        'id', 'business_id', 'branch_id', 'category_id',
        'name', 'description', 'sku', 'barcode', 'unit',
        'unit_cost', 'unit_price', 'unit_price_2', 'reorder_point',
        'active', 'is_sellable', 'tax_exempt', 'show_in_public_catalog', 'image_path', 'metadata',
    ];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'is_sellable' => 'boolean',
            'tax_exempt' => 'boolean',
            'show_in_public_catalog' => 'boolean',
            'unit_cost' => 'float',
            'unit_price' => 'float',
            'unit_price_2' => 'float',
            'reorder_point' => 'float',
            'metadata' => 'json',
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        if (empty($this->image_path)) {
            return null;
        }
        $v = $this->updated_at ? $this->updated_at->timestamp : 1;
        return "/public/products/{$this->id}/image?v={$v}";
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class);
    }
}
