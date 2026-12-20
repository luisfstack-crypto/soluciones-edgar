<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceTierPrice extends Model
{
    protected $fillable = ['service_id', 'pricing_tier_id', 'price', 'override_type', 'override_value'];

    protected $casts = ['price' => 'decimal:2', 'override_value' => 'decimal:2'];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function pricingTier()
    {
        return $this->belongsTo(PricingTier::class);
    }
}
