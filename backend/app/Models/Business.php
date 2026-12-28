<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Business extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'name', 'slug', 'phone', 'address', 'timezone', 'currency',
        'ves_exchange_rate', 'employee_ves_rate', 'niche_type',
        'product_price1_markup', 'product_price2_markup',
        'tax_enabled', 'tax_rate',
        'catalog_enabled', 'catalog_config',
        'theme_config', 'terminology', 'job_titles', 'service_categories',
        'features', 'multi_branch_enabled', 'active', 'deleted_at',
        'whatsapp_enabled', 'whatsapp_base_url', 'whatsapp_api_key',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'multi_branch_enabled' => 'boolean',
            'whatsapp_enabled' => 'boolean',
            'ves_exchange_rate' => 'float',
            'employee_ves_rate' => 'float',
            'product_price1_markup' => 'float',
            'product_price2_markup' => 'float',
            'tax_enabled' => 'boolean',
            'tax_rate' => 'float',
            'catalog_enabled' => 'boolean',
            'catalog_config' => 'json',
            'theme_config' => 'json',
            'terminology' => 'json',
            'job_titles' => 'json',
            'service_categories' => 'json',
            'features' => 'json',
        ];
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function whatsappInstances(): HasMany
    {
        return $this->hasMany(WhatsAppInstance::class);
    }

    public function billingPlan(): HasOne
    {
        return $this->hasOne(BusinessBillingPlan::class);
    }

    public function catalogMediaUrl(string $type): ?string
    {
        $cfg = is_array($this->catalog_config) ? $this->catalog_config : [];
        $pathKey = $type === 'banner' ? 'banner_path' : 'logo_path';
        $verKey = $type === 'banner' ? 'banner_updated_at' : 'logo_updated_at';
        if (empty($cfg[$pathKey]) || empty($this->slug)) {
            return null;
        }
        $v = $cfg[$verKey] ?? ($this->updated_at ? $this->updated_at->timestamp : 1);
        return "/public/catalog/{$this->slug}/media/{$type}?v={$v}";
    }
}
