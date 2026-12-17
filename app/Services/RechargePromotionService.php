<?php

namespace App\Services;

use App\Models\DepositRequest;
use App\Models\RechargePromotion;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RechargePromotionService
{
    public function eligiblePromotions(User $user, ?float $amount = null, bool $lock = false): Collection
    {
        if (! Schema::hasTable('recharge_promotions')) {
            return new Collection();
        }

        $tierId = app(PricingService::class)->effectiveTier($user)?->id;
        $promotions = RechargePromotion::currentlyActive()
            ->where(fn ($query) => $query->whereNull('pricing_tier_id')->orWhere('pricing_tier_id', $tierId))
            ->when($amount !== null, fn ($query) => $query->where('min_amount', '<=', $amount))
            ->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get();

        return $promotions->filter(fn (RechargePromotion $promotion) =>
            $promotion->max_uses_per_user === null ||
            $user->transactions()->where('type', 'bono_promocion')
                ->where('recharge_promotion_id', $promotion->id)->count() < $promotion->max_uses_per_user
        );
    }

    public function quote(User $user, float $amount, bool $lock = false): array
    {
        $promotion = $this->eligiblePromotions($user, $amount, $lock)
            ->sortByDesc(fn (RechargePromotion $promotion) => $promotion->bonusFor($amount))
            ->first();

        $bonus = $promotion?->bonusFor($amount) ?? 0.0;
        $amount = round($amount, 2);
        $bonus = max(0.0, $bonus);
        $promotion = $bonus > 0 ? $promotion : null;

        return [
            'amount' => $amount,
            'bonus' => $bonus,
            'total' => round($amount + $bonus, 2),
            'promotion_id' => $promotion?->id,
            'promotion_name' => $promotion?->name,
        ];
    }

    public function breakdown(array $quote): string
    {
        return sprintf('Recarga $%s + Bono promoción $%s = Saldo acreditado $%s (%s)',
            number_format($quote['amount'], 2),
            number_format($quote['bonus'], 2),
            number_format($quote['total'], 2),
            $quote['promotion_name'] ?? 'No aplica ninguna promoción'
        );
    }

    public function deleteUnapproved(DepositRequest $request): bool
    {
        return DB::transaction(function () use ($request): bool {
            $deposit = DepositRequest::query()->lockForUpdate()->find($request->id);

            if (! $deposit || ! in_array($deposit->status, ['pending', 'rejected'], true)
                || $deposit->transactions()->where('type', 'deposit')->exists()) {
                return false;
            }

            return (bool) $deposit->delete();
        });
    }

    public function approve(DepositRequest $request, ?array $expectedQuote = null): ?array
    {
        return DB::transaction(function () use ($request, $expectedQuote) {
            $deposit = DepositRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($deposit->status !== 'pending' || $deposit->transactions()->where('type', 'deposit')->exists()) {
                return null;
            }

            // Serialize approvals for the same user, including the promotion usage check.
            $user = User::query()->lockForUpdate()->findOrFail($deposit->user_id);
            $quote = $this->quote($user, (float) $deposit->amount, true);

            if ($expectedQuote !== null && $quote != $expectedQuote) {
                throw new \DomainException('La promoción o el monto cambió. Revisa el saldo acreditado y confirma nuevamente.');
            }

            $user->addBalance($quote['amount'], 'deposit', "Recarga Aprobada (Ref: {$deposit->tracking_key})", $deposit);

            if ($quote['bonus'] > 0) {
                $user->increment('balance', $quote['bonus']);
                $user->transactions()->create([
                    'type' => 'bono_promocion',
                    'amount' => $quote['bonus'],
                    'description' => 'Bono promoción (Ref: '.$deposit->tracking_key.')',
                    'reference_type' => $deposit->getMorphClass(),
                    'reference_id' => $deposit->id,
                    'recharge_promotion_id' => $quote['promotion_id'],
                ]);
            }

            $deposit->setRelation('user', $user);
            $deposit->update(['status' => 'approved']);

            return $quote;
        });
    }
}
