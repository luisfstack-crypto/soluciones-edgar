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

    public function delete()
    {
        return $this->getConnection()->transaction(function () {
            $tier = $this->newQuery()->lockForUpdate()->find($this->getKey());

            if ($tier === null) {
                return false;
            }

            foreach (['orders', 'recharge_promotions', 'service_tier_prices', 'users'] as $table) {
                if ($this->getConnection()->table($table)->where('pricing_tier_id', $tier->id)->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'pricing_tier' => 'Este nivel de tarifa está en uso. Desactívalo en lugar de eliminarlo.',
                    ]);
                }
            }

            if ($tier->is_default) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'pricing_tier' => 'No se puede eliminar el nivel de tarifa predeterminado.',
                ]);
            }

            return parent::delete();
        });
    }

    public function prices()
    {
        return $this->hasMany(ServiceTierPrice::class);
    }
}
