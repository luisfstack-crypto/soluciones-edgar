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
        $resolved = $this->resolve($service, $user);

        return [
            'price' => $resolved['final_price'],
            'pricing_tier_id' => $resolved['pricing_tier_id'],
            'special' => $resolved['is_special_price'],
        ];
    }

    public const MODES = [
        'inherit' => 'Heredar % del nivel',
        'fixed_price' => 'Precio fijo ($)',
        'discount_amount' => 'Descuento en pesos (-$)',
        'discount_pct' => 'Descuento en % (-%)',
    ];

    public function resolve(Service $service, User|PricingTier|null $customer, ?float $bonus = null): array
    {
        $tier = $customer instanceof PricingTier ? $customer : $this->effectiveTier($customer);
        $override = $tier ? $service->tierPrices()->where('pricing_tier_id', $tier->id)->first() : null;

        return $this->calculate(
            $service, $tier,
            $override ? ($override->getAttributes()['override_type'] ?? 'fixed_price') : 'inherit',
            $override ? (float) ($override->getAttributes()['override_value'] ?? $override->price) : null,
            $bonus ?? $this->highestActiveRechargeBonusPercentage() ?? 0.0,
        );
    }

    public function calculate(Service $service, ?PricingTier $tier, string $mode, ?float $value, float $bonus = 0): array
    {
        $public = (float) $service->price;
        $price = match ($mode) {
            'fixed_price' => $value ?? $public,
            'discount_amount' => $public - ($value ?? 0),
            'discount_pct' => $public * (1 - ($value ?? 0) / 100),
            default => $public * (1 - (float) ($tier?->base_discount_pct ?? 0) / 100),
        };
        $price = round($mode === 'fixed_price' ? $price : max(0, min($public, $price)), 2);
        $discount = round($public - $price, 2);
        $effective = $price / (1 + $bonus / 100);
        $special = $mode !== 'inherit';
        $cost = array_key_exists('cost', $service->getAttributes()) ? $service->docmxCost() : null;

        return [
            'final_price' => $price,
            'pricing_tier_id' => $tier?->id,
            'source' => $special ? 'override' : 'tier_base',
            'override_type' => $special ? $mode : null,
            'override_value' => $special ? $value : null,
            'discount_amount' => $discount,
            'discount_pct' => $public > 0 ? round($discount / $public * 100, 2) : 0.0,
            'is_special_price' => $special,
            'effective_price_with_bonus' => round($effective, 2),
            'below_cost_with_bonus' => $cost !== null && $effective < $cost,
        ];
    }

    public function saveOverride(Service $service, PricingTier $tier, string $mode, ?float $value): void
    {
        $query = $service->tierPrices()->where('pricing_tier_id', $tier->id);
        if ($mode === 'inherit') {
            $query->delete();
            return;
        }

        $quote = $this->calculate($service, $tier, $mode, $value);
        $service->tierPrices()->updateOrCreate(['pricing_tier_id' => $tier->id], [
            'override_type' => $mode,
            'override_value' => $value,
            'price' => $quote['final_price'],
        ]);
    }

    public function validateOverride(Service $service, string $mode, mixed $value, string $field): void
    {
        if (! array_key_exists($mode, self::MODES)) {
            throw ValidationException::withMessages([$field => 'Selecciona un modo de precio válido.']);
        }
        if ($mode === 'inherit') {
            return;
        }

        $maximum = match ($mode) {
            'discount_pct' => 100,
            'discount_amount' => (float) $service->price,
            default => 99999999.99,
        };
        $validator = \Illuminate\Support\Facades\Validator::make(
            ['value' => $value],
            ['value' => ['required', 'numeric', 'min:0', "max:{$maximum}", 'decimal:0,2']],
            ['*' => 'Introduce un valor válido dentro del rango permitido.'],
        );
        if ($validator->fails()) {
            throw ValidationException::withMessages([$field => 'Introduce un valor válido dentro del rango permitido.']);
        }
    }

    public function effectiveTier(?User $user): ?PricingTier
    {
        $tier = ($user?->getAttributes()['pricing_tier_id'] ?? null) ? $user->pricingTier()->first() : null;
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
