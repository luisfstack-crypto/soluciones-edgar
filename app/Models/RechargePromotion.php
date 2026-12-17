<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RechargePromotion extends Model
{
    protected $fillable = [
        'name', 'bonus_type', 'bonus_value', 'min_amount', 'pricing_tier_id',
        'starts_at', 'ends_at', 'max_uses_per_user', 'is_active',
    ];

    protected $casts = [
        'bonus_value' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'max_uses_per_user' => 'integer',
        'is_active' => 'boolean',
    ];

    public function pricingTier()
    {
        return $this->belongsTo(PricingTier::class);
    }

    public function scopeCurrentlyActive(Builder $query): Builder
    {
        $now = now('America/Mexico_City')->toDateTimeString();

        return $query->where('is_active', true)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now);
    }

    public function bonusFor(float $amount): float
    {
        return round($this->bonus_type === 'percentage'
            ? $amount * (float) $this->bonus_value / 100
            : (float) $this->bonus_value, 2);
    }

    public function bonusLabel(): string
    {
        return $this->bonus_type === 'percentage'
            ? number_format((float) $this->bonus_value, 2).'%'
            : '$'.number_format((float) $this->bonus_value, 2);
    }
}
