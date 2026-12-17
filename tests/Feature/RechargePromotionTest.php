<?php

namespace Tests\Feature;

use App\Models\DepositRequest;
use App\Models\PricingTier;
use App\Models\RechargePromotion;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PricingService;
use App\Services\RechargePromotionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RechargePromotionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.promotion_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::setDefaultConnection('promotion_test');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('balance', 10, 2)->default(0);
            $table->timestamps();
        });

        foreach (['services', 'orders'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
            });
        }

        (require database_path('migrations/2026_12_17_000001_create_pricing_tiers.php'))->up();
        (require database_path('migrations/2026_02_06_160759_create_deposit_requests_table.php'))->up();

        // Use the widened ledger check in SQLite without rebuilding any tables.
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->enum('type', ['deposit', 'purchase', 'refund', 'bono_promocion']);
            $table->decimal('amount', 10, 2);
            $table->nullableMorphs('reference');
            $table->string('description');
            $table->timestamps();
        });

        (require database_path('migrations/2026_12_17_000002_create_recharge_promotions.php'))->up();

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-17 12:00:00', 'America/Mexico_City'));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        DB::purge('promotion_test');
        parent::tearDown();
    }

    private function promotion(array $attributes = []): RechargePromotion
    {
        return RechargePromotion::create(array_replace([
            'name' => 'December',
            'bonus_type' => 'percentage',
            'bonus_value' => 10,
            'min_amount' => 500,
            'starts_at' => '2026-12-17 11:00:00',
            'ends_at' => '2026-12-17 13:00:00',
            'is_active' => true,
        ], $attributes));
    }

    private function deposit(User $user, string $key): DepositRequest
    {
        return DepositRequest::withoutEvents(fn () => $user->depositRequests()->create([
            'amount' => 500, 'bank_name' => 'Bank', 'tracking_key' => $key,
            'proof_image_path' => 'proof.png', 'status' => 'pending',
        ]));
    }

    public function test_referenced_tier_cannot_be_deleted_and_scoped_promotion_stays_scoped(): void
    {
        $tier = PricingTier::create(['name' => 'Special']);
        $promotion = $this->promotion(['pricing_tier_id' => $tier->id]);

        try {
            $tier->delete();
            $this->fail('Referenced tier was deleted.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('pricing_tier', $exception->errors());
        }

        $this->assertSame($tier->id, $promotion->fresh()->pricing_tier_id);
        $this->assertNotNull($tier->fresh());

        foreach (['orders', 'service_tier_prices', 'users'] as $table) {
            $referenced = PricingTier::create(['name' => $table]);
            $attributes = ['pricing_tier_id' => $referenced->id];
            if ($table === 'users') {
                $attributes['name'] = 'Client';
            } elseif ($table === 'service_tier_prices') {
                $attributes['price'] = 10;
            }
            DB::table($table)->insert($attributes);

            try {
                $referenced->delete();
                $this->fail("Tier referenced by {$table} was deleted.");
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $this->assertArrayHasKey('pricing_tier', $exception->errors());
            }
            $this->assertNotNull($referenced->fresh());
        }
    }

    public function test_stale_deposit_delete_cannot_remove_approved_request(): void
    {
        $user = User::create(['name' => 'Client']);
        $deposit = $this->deposit($user, 'approved');
        $service = app(RechargePromotionService::class);
        $service->approve($deposit);

        $this->assertFalse($service->deleteUnapproved($deposit));
        $this->assertSame('approved', $deposit->fresh()->status);
        $this->assertEquals(500, $user->fresh()->balance);
        $this->assertTrue($service->deleteUnapproved($this->deposit($user, 'pending')));
    }

    public function test_eligibility_uses_tier_amount_local_date_window_and_usage_limit(): void
    {
        $default = PricingTier::create(['name' => 'Public', 'is_default' => true]);
        $special = PricingTier::create(['name' => 'Special']);
        $user = User::create(['name' => 'Client', 'pricing_tier_id' => $special->id]);
        $global = $this->promotion();
        $limited = $this->promotion(['pricing_tier_id' => $special->id, 'max_uses_per_user' => 1]);
        $public = $this->promotion(['pricing_tier_id' => $default->id]);
        $this->promotion(['is_active' => false]);
        $this->promotion(['starts_at' => '2026-12-17 12:00:01']);
        $this->promotion(['ends_at' => '2026-12-17 11:59:59']);
        $this->promotion(['min_amount' => 501]);
        $startBoundary = $this->promotion(['starts_at' => '2026-12-17 12:00:00']);
        $endBoundary = $this->promotion(['ends_at' => '2026-12-17 12:00:00']);

        $service = app(RechargePromotionService::class);
        $this->assertSame([$global->id, $limited->id, $startBoundary->id, $endBoundary->id],
            $service->eligiblePromotions($user, 500)->modelKeys());
        $this->assertEmpty($service->eligiblePromotions($user, 499));

        $user->transactions()->create([
            'type' => 'bono_promocion', 'amount' => 50,
            'description' => 'Previous bonus', 'recharge_promotion_id' => $limited->id,
        ]);
        $this->assertNotContains($limited->id, $service->eligiblePromotions($user, 500)->modelKeys());
        $special->update(['is_active' => false]);
        $this->assertContains($public->id, $service->eligiblePromotions($user->fresh(), 500)->modelKeys());
    }

    public function test_approval_selects_one_bonus_records_separate_ledger_rows_and_prevents_double_credit(): void
    {
        $user = User::create(['name' => 'Client']);
        $this->promotion();
        $best = $this->promotion(['bonus_type' => 'fixed', 'bonus_value' => 75, 'max_uses_per_user' => 1]);
        $deposit = $this->deposit($user, 'FIRST');
        $service = app(RechargePromotionService::class);

        $quote = $service->quote($user, 500);
        $this->assertSame($best->id, $quote['promotion_id']);
        $this->assertSame(575.0, $quote['total']);
        $this->assertSame($quote, $service->approve($deposit, $quote));
        $this->assertNull($service->approve($deposit));
        $this->assertEquals(575, $user->fresh()->balance);
        $this->assertEquals('approved', $deposit->fresh()->status);
        $this->assertCount(2, $deposit->transactions()->get());
        $this->assertDatabaseHas('transactions', [
            'type' => 'deposit', 'amount' => 500, 'reference_id' => $deposit->id,
            'recharge_promotion_id' => null,
        ]);
        $this->assertDatabaseHas('transactions', [
            'type' => 'bono_promocion', 'amount' => 75, 'reference_type' => DepositRequest::class,
            'reference_id' => $deposit->id, 'recharge_promotion_id' => $best->id,
        ]);

        // Cash receipts are deposit amounts; the bonus only increases wallet balance.
        $this->assertEquals(500, Transaction::where('type', 'deposit')->sum('amount'));
        $this->assertEquals(550, $service->approve($this->deposit($user, 'SECOND'))['total']);
        $this->assertEquals(1125, $user->fresh()->balance);
        $this->assertEquals(1000, DepositRequest::where('status', 'approved')->sum('amount'));
    }

    public function test_approval_without_a_promotion_credits_only_cash_and_pending_income_uses_deposit_amounts(): void
    {
        $user = User::create(['name' => 'Client']);
        $this->promotion(['min_amount' => 600]);
        $first = $this->deposit($user, 'CASH');
        $this->deposit($user, 'PENDING');
        $service = app(RechargePromotionService::class);

        $quote = $service->quote($user, 500);
        $this->assertSame(0.0, $quote['bonus']);
        $this->assertStringContainsString('No aplica ninguna promoción', $service->breakdown($quote));
        $this->assertSame($quote, $service->approve($first, $quote));
        $this->assertCount(1, $first->transactions()->get());
        $this->assertEquals(500, $user->fresh()->balance);

        $this->promotion();
        $bonusDeposit = $this->deposit($user, 'BONUS');
        $this->assertEquals(550, $service->approve($bonusDeposit)['total']);
        $this->assertEquals(500, DepositRequest::where('status', 'pending')->sum('amount'));
        $this->assertEquals(1000, Transaction::where('type', 'deposit')->sum('amount'));
        $this->assertEquals(1050, $user->fresh()->balance);
    }

    public function test_stale_confirmation_and_pricing_warning(): void
    {
        $user = User::create(['name' => 'Client']);
        $promotion = $this->promotion(['bonus_value' => 12.5]);
        $this->promotion(['bonus_type' => 'fixed', 'bonus_value' => 100]);
        $this->promotion(['bonus_value' => 50, 'ends_at' => '2026-12-17 11:59:59']);
        $service = app(RechargePromotionService::class);
        $deposit = $this->deposit($user, 'STALE');
        $quote = $service->quote($user, 500);
        $this->assertSame(88.89, app(PricingService::class)->effectivePrice(100));
        $this->assertSame(62.5, $promotion->bonusFor(500));
        RechargePromotion::where('bonus_type', 'fixed')->first()->update(['is_active' => false]);

        try {
            $service->approve($deposit, $quote);
            $this->fail('A stale confirmation was accepted.');
        } catch (\DomainException) {
            $this->assertSame('pending', $deposit->fresh()->status);
            $this->assertEquals(0, $user->fresh()->balance);
            $this->assertEquals(0, Transaction::count());
        }
    }
}
