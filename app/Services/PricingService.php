<?php

namespace App\Services;

use App\Models\PricingTier;
use App\Models\RechargePromotion;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PricingService
{
    public function quote(Service $service, ?User $user): array
    {
        $tier = $this->effectiveTier($user);

        $price = (float) $service->price;
        if ($tier && ! $tier->is_default) {
            $price = (float) ($service->tierPrices()->where('pricing_tier_id', $tier->id)->value('price') ?? $price);
        }

        return ['price' => $price, 'pricing_tier_id' => $tier?->id, 'special' => $price !== (float) $service->price];
    }

    public function effectiveTier(?User $user): ?PricingTier
    {
        $tier = ($user?->getAttributes()['pricing_tier_id'] ?? null) ? $user->pricingTier : null;
        if (! $tier?->is_active || $tier->is_default) {
            $tier = Schema::hasTable('pricing_tiers')
                ? PricingTier::where('is_default', true)->first()
                : null;
        }

        return $tier;
    }

    public function prefill(float $publicPrice, float $discount): float
    {
        return round($publicPrice * (1 - $discount / 100), 0);
    }

    public function margin(float $price, ?float $cost): ?float
    {
        return $cost === null ? null : round($price - $cost, 2);
    }

    public function warning(float $price, ?float $cost): ?string
    {
        $margin = $this->margin($price, $cost);

        return $margin === null ? 'warning' : ($margin < 0 ? 'danger' : null);
    }

    public function lossDescription(string $name, float $price, float $cost): string
    {
        return sprintf('%s — Precio $%.2f | Costo DocMX $%.2f | Pérdida $%.2f', $name, $price, $cost, $cost - $price);
    }

    public function requireConfirmation(array $losses, bool $confirmed, string $field): void
    {
        if ($losses !== [] && ! $confirmed) {
            throw ValidationException::withMessages([$field => 'Confirma los precios por debajo del costo: '.implode('; ', $losses)]);
        }
    }

    public function effectivePrice(float $price, ?float $maxBonusPct = null): ?float
    {
        $maxBonusPct ??= $this->highestActiveRechargeBonusPercentage();

        return $maxBonusPct === null ? null : round($price / (1 + $maxBonusPct / 100), 2);
    }

    public function highestActiveRechargeBonusPercentage(): ?float
    {
        if (! Schema::hasTable('recharge_promotions')) {
            return null;
        }

        $bonus = RechargePromotion::currentlyActive()->where('bonus_type', 'percentage')->max('bonus_value');

        return $bonus === null ? null : (float) $bonus;
    }
}
