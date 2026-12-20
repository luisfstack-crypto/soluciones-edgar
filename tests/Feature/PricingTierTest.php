<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PricingTier;
use App\Models\Service;
use App\Models\User;
use App\Observers\OrderObserver;
use App\Services\PricingService;
use Database\Seeders\PricingTierSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PricingTierTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.pricing_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::setDefaultConnection('pricing_test');
        foreach (['users', 'services', 'orders'] as $table) {
            Schema::create($table, function (Blueprint $table) {
                $table->id();
                $table->timestamps();
            });
        }
        Schema::table('services', function (Blueprint $table) {
            $table->string('name')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('cost', 10, 2)->nullable();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('price_at_purchase', 10, 2);
            $table->decimal('service_cost_snapshot', 10, 2);
            $table->decimal('service_price_snapshot', 10, 2);
        });
        (require database_path('migrations/2026_12_17_000001_create_pricing_tiers.php'))->up();
        (new PricingTierSeeder())->run();
    }

    protected function tearDown(): void
    {
        DB::purge('pricing_test');
        parent::tearDown();
    }

    public function test_exact_prices_fallback_badge_and_snapshot(): void
    {
        $pricing = new PricingService();
        $public = PricingTier::where('is_default', true)->firstOrFail();
        $tier = PricingTier::where('seed_key', 'reseller')->firstOrFail();
        $service = Service::create(['price' => 9, 'cost' => 6]);
        $user = new User();

        $this->assertSame(['price' => 9.0, 'pricing_tier_id' => $public->id, 'special' => false], $pricing->quote($service, $user));
        $user->pricing_tier_id = $tier->id;
        $this->assertFalse($pricing->quote($service, $user)['special']);
        $service->tierPrices()->create(['pricing_tier_id' => $tier->id, 'price' => 9]);
        $this->assertTrue($pricing->quote($service, $user)['special']);
        $service->tierPrices()->where('pricing_tier_id', $tier->id)->update(['price' => 7.20]);
        $this->assertSame(7.2, $pricing->quote($service, $user)['price']);
        $this->assertTrue($pricing->quote($service, $user)['special']);

        $order = new Order();
        $order->setRelation('user', $user)->setRelation('service', $service);
        (new OrderObserver())->creating($order);
        $this->assertSame(7.2, $order->price_at_purchase);
        $this->assertSame($tier->id, $order->pricing_tier_id);
        $this->assertEquals(6, $order->service_cost_snapshot);
        Order::withoutEvents(fn () => $order->save());
        $service->update(['price' => 15, 'cost' => 12]);
        $tier->update(['name' => 'Edited', 'is_active' => false, 'base_discount_pct' => 10]);
        $user->unsetRelation('pricingTier');
        $this->assertSame(15.0, $pricing->quote($service, $user)['price']);
        $this->assertEquals(7.2, $order->fresh()->price_at_purchase);
        $this->assertEquals(6, $order->fresh()->service_cost_snapshot);
        (new PricingTierSeeder())->run();
        $this->assertSame(3, PricingTier::count());
        $this->assertSame('Edited', $tier->fresh()->name);
        $this->assertEquals(10, $tier->fresh()->base_discount_pct);
    }

    public function test_service_creation_requires_explicit_below_cost_confirmation(): void
    {
        $page = new class extends \App\Filament\Resources\ServiceResource\Pages\CreateService {
            public function validateCreation(array $data): array
            {
                return $this->mutateFormDataBeforeCreate($data);
            }
        };

        $data = ['name' => 'Service', 'price' => 5, 'cost' => 6];
        try {
            $page->validateCreation($data);
            $this->fail('Below-cost creation was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('data.confirm_losses', $exception->errors());
        }
        $this->assertSame($data, $page->validateCreation($data + ['confirm_losses' => true]));
    }

    public function test_matrix_requires_confirmation_before_persisting_loss(): void
    {
        (require database_path('migrations/2026_12_19_000001_add_service_tier_price_overrides.php'))->up();
        $tier = PricingTier::where('seed_key', 'wholesale')->firstOrFail();
        $service = Service::create(['name' => 'Recibo CFE', 'price' => 9, 'cost' => 6]);
        $unknown = Service::create(['name' => 'Sin costo', 'price' => 20, 'cost' => null]);
        $page = new \App\Filament\Resources\PricingTierResource\Pages\EditTierPrices();
        $page->mount($tier->id);
        $page->modes = [$service->id => 'fixed_price', $unknown->id => 'fixed_price'];
        $page->prices = [$service->id => '5.85', $unknown->id => '12.50'];

        try {
            $page->save();
            $this->fail('The matrix accepted a loss without confirmation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('confirmed', $exception->errors());
            $this->assertStringContainsString('Recibo CFE', $exception->errors()['confirmed'][0]);
        }
        $this->assertSame(0, $tier->prices()->count());
        $page->confirmed = true;
        $page->updatedConfirmed(true);
        $page->save();
        $this->assertEquals(5.85, $tier->prices()->where('service_id', $service->id)->value('price'));
        $this->assertEquals(12.50, $tier->prices()->where('service_id', $unknown->id)->value('price'));
    }

    public function test_dynamic_modes_and_legacy_backfill(): void
    {
        $pricing = new PricingService();
        $tier = PricingTier::where('is_default', true)->firstOrFail();
        $service = Service::create(['name' => 'Service', 'price' => 100, 'cost' => 59]);
        $legacy = Service::create(['name' => 'Legacy', 'price' => 100]);
        $legacy->tierPrices()->create(['pricing_tier_id' => $tier->id, 'price' => 72.35]);
        (require database_path('migrations/2026_12_19_000001_add_service_tier_price_overrides.php'))->up();
        $this->assertEquals('fixed_price', $legacy->tierPrices()->first()->override_type);
        $this->assertEquals(72.35, $legacy->tierPrices()->first()->override_value);

        foreach ([20 => 80, 35 => 65, 5 => 95] as $discount => $price) {
            $tier->update(['base_discount_pct' => $discount]);
            $quote = $pricing->resolve($service, new User());
            $this->assertEquals($price, $quote['final_price']);
            $this->assertFalse($quote['is_special_price']);
            $this->assertSame($tier->id, $quote['pricing_tier_id']);
            $this->assertEquals(72.35, $pricing->resolve($legacy, $tier)['final_price']);
        }
        $service->update(['price' => 70]);
        foreach (['fixed_price' => [60, 60], 'discount_amount' => [10, 60], 'discount_pct' => [10, 63]] as $mode => [$value, $price]) {
            $pricing->saveOverride($service, $tier, $mode, $value);
            $quote = $pricing->resolve($service, $tier);
            $this->assertEquals($price, $quote['final_price']);
            $this->assertTrue($quote['is_special_price']);
            $this->assertEquals(70 - $price, $quote['discount_amount']);
            $this->assertEquals($price, $service->tierPrices()->first()->price);
        }
        $service->update(['price' => 80]);
        $this->assertEquals(72, $pricing->resolve($service, $tier)['final_price']);
        $service->update(['price' => 70]);
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('type');
        });
        (require database_path('migrations/2026_12_17_000002_create_recharge_promotions.php'))->up();
        $promotion = \App\Models\RechargePromotion::create([
            'name' => 'Bonus', 'bonus_type' => 'percentage', 'bonus_value' => 10,
            'min_amount' => 0, 'starts_at' => now('America/Mexico_City')->subDay(),
            'ends_at' => now('America/Mexico_City')->addDay(), 'is_active' => true,
        ]);
        $quote = $pricing->resolve($service, $tier);
        $this->assertEquals(57.27, $quote['effective_price_with_bonus']);
        $this->assertTrue($quote['below_cost_with_bonus']);
        $promotion->update(['is_active' => false]);
        $this->assertFalse($pricing->resolve($service, $tier)['below_cost_with_bonus']);
        $pricing->saveOverride($service, $tier, 'inherit', null);
        $this->assertFalse($pricing->resolve($service, $tier)['is_special_price']);
        $this->assertEquals(66.5, $pricing->resolve($service, $tier)['final_price']);
        $this->assertEquals(1, $tier->prices()->count());
    }

    public function test_reference_prices_and_guard(): void
    {
        $pricing = new PricingService();
        foreach ([
            [9, 6, 7.20, 5.85, 1.20, -0.15, 7, 6],
            [20, 8, 16, 13, 8, 5, 16, 13],
            [50, 14, 40, 32.50, 26, 18.50, 40, 33],
            [75, 14, 60, 48.75, 46, 34.75, 60, 49],
        ] as [$public, $cost, $retail, $wholesale, $retailMargin, $wholesaleMargin, $retailRounded, $wholesaleRounded]) {
            $this->assertEquals($retail, round($public * .8, 2));
            $this->assertEquals($wholesale, round($public * .65, 2));
            $this->assertEquals($retailMargin, $pricing->margin($retail, $cost));
            $this->assertEquals($wholesaleMargin, $pricing->margin($wholesale, $cost));
            $this->assertEquals($retailRounded, $pricing->prefill($public, 20));
            $this->assertEquals($wholesaleRounded, $pricing->prefill($public, 35));
        }
        $this->assertSame(5.32, $pricing->effectivePrice(5.85, 10));
        $this->assertNull($pricing->effectivePrice(5.85));
        $this->assertSame('warning', $pricing->warning(5.85, null));
        $this->assertSame('danger', $pricing->warning(5.85, 6));
        $loss = $pricing->lossDescription('Recibo CFE', 5.85, 6);
        $pricing->requireConfirmation([$loss], true, 'confirmation');
        $pricing->requireConfirmation([], false, 'confirmation');
        $this->expectException(ValidationException::class);
        $pricing->requireConfirmation([$loss], false, 'confirmation');
    }
}
