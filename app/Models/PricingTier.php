<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PricingTier extends Model
{
    protected $fillable = ['seed_key', 'name', 'description', 'base_discount_pct', 'is_default', 'is_active', 'sort_order'];

    protected $casts = [
        'base_discount_pct' => 'decimal:2',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function prices()
    {
        return $this->hasMany(ServiceTierPrice::class);
    }
}
