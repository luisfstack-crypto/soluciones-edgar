<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClientServiceCatalogTest extends TestCase
{
    private string $originalDefaultConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalDefaultConnection = config('database.default');
        config(['database.connections.client_catalog_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::purge('client_catalog_test');
        DB::setDefaultConnection('client_catalog_test');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->decimal('balance', 10, 2)->default(0);
            $table->boolean('is_admin')->default(false);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('suggested_price', 10, 2)->nullable();
            $table->string('processing_time')->nullable();
            $table->string('code')->nullable();
            $table->string('active_schedule')->nullable();
            $table->json('form_schema')->nullable();
            $table->boolean('has_schedule')->default(false);
            $table->json('schedule_days')->nullable();
            $table->time('schedule_start')->nullable();
            $table->time('schedule_end')->nullable();
            $table->boolean('is_maintenance')->default(false);
            $table->string('maintenance_message')->nullable();
            $table->timestamps();
        });

        Schema::create('banners', function (Blueprint $table): void {
            $table->id();
            $table->string('title')->nullable();
            $table->text('content')->nullable();
            $table->string('type')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::setDefaultConnection($this->originalDefaultConnection);
        DB::purge('client_catalog_test');

        parent::tearDown();
    }

    public function test_client_catalog_renders_mixed_service_availability_and_null_category(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-05 18:00:00', 'America/Mexico_City'));

        $client = User::create([
            'name' => 'Client',
            'email' => 'client@example.test',
            'email_verified_at' => now(),
            'password' => 'password',
            'balance' => 100,
            'is_admin' => false,
        ]);
        $category = Category::create(['name' => 'General']);

        Service::create([
            'category_id' => $category->id,
            'name' => 'Servicio normal',
            'price' => 25,
        ]);
        Service::create([
            'category_id' => $category->id,
            'name' => 'Servicio en mantenimiento',
            'price' => 25,
            'is_maintenance' => true,
            'maintenance_message' => 'Regresamos pronto',
        ]);
        Service::create([
            'category_id' => $category->id,
            'name' => 'Servicio fuera de horario',
            'price' => 25,
            'has_schedule' => true,
            'schedule_days' => [1],
            'schedule_start' => '09:00:00',
            'schedule_end' => '17:00:00',
        ]);
        Service::create([
            'name' => 'Servicio sin categoría',
            'price' => 25,
        ]);

        $response = $this->actingAs($client)->get('/app/services');

        $response->assertOk();
        $response->assertSee('Servicio normal');
        $response->assertSee('Servicio en mantenimiento');
        $response->assertSee('Servicio fuera de horario');
        $response->assertSee('Servicio sin categoría');
        $response->assertSee('En mantenimiento');
        $response->assertSee('Regresamos pronto');
    }

    public function test_client_can_open_single_service_purchase_page(): void
    {
        $client = User::create([
            'name' => 'Client',
            'email' => 'buyer@example.test',
            'email_verified_at' => now(),
            'password' => 'password',
            'balance' => 100,
            'is_admin' => false,
        ]);
        $service = Service::create([
            'name' => 'Localizar NSS',
            'code' => 'localizar-nss',
            'price' => 20,
        ]);

        $this->withoutExceptionHandling();
        $this->actingAs($client)->get('/app/buy-service?service='.$service->id)
            ->assertOk()
            ->assertSee('20.00 MXN')
            ->assertSee('80.00 MXN')
            ->assertDontSee('Precio especial');
    }

    public function test_client_purchase_page_displays_special_price_and_projected_balance(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
        });
        (require database_path('migrations/2026_12_17_000001_create_pricing_tiers.php'))->up();
        (new \Database\Seeders\PricingTierSeeder())->run();

        $tier = \App\Models\PricingTier::where('seed_key', 'reseller')->firstOrFail();
        $client = User::create([
            'name' => 'Client',
            'email' => 'buyer@example.test',
            'email_verified_at' => now(),
            'password' => 'password',
            'balance' => 100,
            'is_admin' => false,
            'pricing_tier_id' => $tier->id,
        ]);
        $service = Service::create([
            'name' => 'Localizar NSS',
            'code' => 'localizar-nss',
            'price' => 20,
        ]);
        $service->tierPrices()->create(['pricing_tier_id' => $tier->id, 'price' => 16]);

        $this->withoutExceptionHandling();
        $this->actingAs($client)->get('/app/buy-service?service='.$service->id)
            ->assertOk()
            ->assertSee('16.00 MXN')
            ->assertSee('84.00 MXN')
            ->assertSee('Precio especial')
            ->assertDontSee('Revendedor');
    }

    public function test_normal_service_does_not_show_maintenance_label(): void
    {
        $client = User::create([
            'name' => 'Client',
            'email' => 'client@example.test',
            'email_verified_at' => now(),
            'password' => 'password',
            'balance' => 100,
            'is_admin' => false,
        ]);
        $category = Category::create(['name' => 'General']);

        Service::create([
            'category_id' => $category->id,
            'name' => 'Servicio normal',
            'price' => 25,
        ]);

        $response = $this->actingAs($client)->get('/app/services');

        $response->assertOk();
        $response->assertSee('Servicio normal');
        $response->assertDontSee('En mantenimiento');
    }

    private function createPricingFixtures(): array
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('pricing_tier_id')->nullable();
        });
        Schema::table('services', function (Blueprint $table): void {
            $table->decimal('cost', 10, 2)->default(0);
        });
        Schema::create('pricing_tiers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->decimal('base_discount_pct', 5, 2)->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('service_tier_prices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('pricing_tier_id');
            $table->decimal('price', 10, 2);
            $table->unique(['service_id', 'pricing_tier_id']);
            $table->timestamps();
            $table->string('override_type')->default('fixed_price');
            $table->decimal('override_value', 10, 2)->nullable();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('service_id');
            $table->string('idempotency_key')->nullable();
            $table->string('status');
            $table->json('input_data')->nullable();
            $table->timestamps();
        });
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('type');
            $table->decimal('amount', 10, 2);
            $table->timestamps();
        });

        $tiers = [];
        foreach (['Público' => 0, 'Revendedor' => 20, 'Mayorista' => 35, 'Personalizado' => 10] as $name => $discount) {
            $tiers[$name] = \App\Models\PricingTier::create([
                'name' => $name, 'base_discount_pct' => $discount, 'is_default' => $name === 'Público',
            ]);
        }
        $service = Service::create([
            'name' => 'Localizar NSS', 'code' => 'localizar-nss', 'price' => 100,
            'suggested_price' => 140, 'cost' => 41.23,
        ]);
        foreach (['Revendedor' => 77, 'Mayorista' => 65, 'Personalizado' => 91] as $name => $price) {
            $service->tierPrices()->create(['pricing_tier_id' => $tiers[$name]->id, 'price' => $price]);
        }

        return [$tiers, $service];
    }

    private function createPricingUser(bool $admin = false, ?int $tierId = null): User
    {
        return User::create([
            'name' => 'Test user', 'email' => ($admin ? 'admin' : 'client').'@example.test',
            'email_verified_at' => now(), 'password' => 'password', 'balance' => 200,
            'is_admin' => $admin, 'pricing_tier_id' => $tierId,
        ]);
    }

    public function test_targeted_pricing_catalog_and_purchase_show_customer_prices(): void
    {
        [$tiers, $service] = $this->createPricingFixtures();
        app(\App\Services\PricingService::class)->saveOverride($service, $tiers['Revendedor'], 'discount_amount', 23);
        $client = $this->createPricingUser(tierId: $tiers['Revendedor']->id);
        foreach (['/app/services', '/app/buy-service?service='.$service->id, '/app/solicitar-por-lote?service='.$service->code] as $url) {
            $response = $this->actingAs($client)->get($url)->assertOk()
                ->assertSee($url === '/app/services' ? 'Tu precio' : 'Total a pagar')->assertSeeText('77.00 MXN')
                ->assertSee('Precio especial')->assertDontSee('41.23')
                ->assertDontSee('Costo DocMX')->assertDontSee('Revendedor')->assertDontSee('Mayorista');
            if (! str_contains($url, 'solicitar-por-lote')) {
                $response->assertSee('Venta al público')->assertSeeText('140.00 MXN');
            }
        }
    }

    public function test_targeted_pricing_prefill_defaults_to_missing_prices_and_can_overwrite(): void
    {
        [$tiers, $service] = $this->createPricingFixtures();
        $tier = $tiers['Revendedor'];
        $missing = Service::create(['name' => 'Missing', 'price' => 100]);
        $zero = Service::create(['name' => 'Zero', 'price' => 100]);
        $zero->tierPrices()->create(['pricing_tier_id' => $tier->id, 'price' => 0]);
        $this->actingAs($this->createPricingUser(admin: true));
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
        $page = \Livewire\Livewire::test(\App\Filament\Resources\PricingTierResource\Pages\EditTierPrices::class, ['record' => $tier->id]);
        $page->callAction('prefill')
            ->assertSet('prices.'.$service->id, '77.00')
            ->assertSet('prices.'.$missing->id, 80.0)
            ->assertSet('prices.'.$zero->id, '0.00');
        $this->assertFalse($tier->prices()->where('service_id', $missing->id)->exists());
        $page->call('save')->assertHasNoErrors();
        $this->assertEquals(77, $tier->prices()->where('service_id', $service->id)->value('price'));
        $this->assertEquals(0, $tier->prices()->where('service_id', $zero->id)->value('price'));
        $this->assertEquals(80, $tier->prices()->where('service_id', $missing->id)->value('price'));
        $page->callAction('prefill', data: ['overwrite_existing' => true])
            ->assertSet('prices.'.$service->id, 80.0)
            ->assertSet('prices.'.$zero->id, 80.0);
        $this->assertEquals(77, $tier->prices()->where('service_id', $service->id)->value('price'));
        $this->assertEquals(0, $tier->prices()->where('service_id', $zero->id)->value('price'));
        $page->call('save')->assertHasNoErrors();
        $this->assertEquals(80, $tier->prices()->where('service_id', $service->id)->value('price'));
        $this->assertEquals(80, $tier->prices()->where('service_id', $zero->id)->value('price'));
    }

    public function test_targeted_pricing_matrix_resets_only_selected_override(): void
    {
        [$tiers, $service] = $this->createPricingFixtures();
        $tier = $tiers['Revendedor'];
        $other = Service::create(['name' => 'Other', 'price' => 100]);
        app(\App\Services\PricingService::class)->saveOverride($other, $tier, 'discount_pct', 10);
        $this->actingAs($this->createPricingUser(admin: true));
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
        $page = \Livewire\Livewire::test(\App\Filament\Resources\PricingTierResource\Pages\EditTierPrices::class, ['record' => $tier->id]);
        $page->set('modes.'.$service->id, 'discount_amount')->set('prices.'.$service->id, '23')
            ->call('save')->assertHasNoErrors();
        $this->assertEquals('discount_amount', $tier->prices()->where('service_id', $service->id)->value('override_type'));
        $page->set('selected', [(string) $service->id])->callAction('resetSelected')
            ->assertSet('modes.'.$service->id, 'inherit');
        $this->assertTrue($tier->prices()->where('service_id', $service->id)->exists());
        $page->call('save')->assertHasNoErrors();
        $this->assertFalse($tier->prices()->where('service_id', $service->id)->exists());
        $this->assertEquals(90, $tier->prices()->where('service_id', $other->id)->value('price'));
        $client = $this->createPricingUser(tierId: $tier->id);
        $this->assertSame(['price' => 80.0, 'pricing_tier_id' => $tier->id, 'special' => false],
            app(\App\Services\PricingService::class)->quote($service, $client));
    }

    public function test_targeted_pricing_admin_preview_is_read_only_for_all_active_tiers(): void
    {
        [$tiers, $service] = $this->createPricingFixtures();
        $admin = $this->createPricingUser(admin: true, tierId: $tiers['Público']->id);
        $this->actingAs($admin)->get('/app/services')->assertOk()->assertSee('Estás viendo los precios de tu propia cuenta.');
        foreach (['Público' => 100, 'Revendedor' => 77, 'Mayorista' => 65, 'Personalizado' => 91] as $name => $price) {
            $url = '/admin/pricing-tiers/'.$tiers[$name]->id.'/preview';
            $response = $this->get($url)->assertOk()
                ->assertSee('Tu precio')->assertSee(number_format($price, 2).' MXN')
                ->assertSee('Venta al público')->assertSee('140.00 MXN')
                ->assertDontSee('Costo DocMX')->assertDontSee('41.23')->assertDontSee('Pagar y Contratar');
            if ($name === 'Público') {
                $response->assertDontSee('Precio especial');
            } else {
                $response->assertSee('Precio especial');
            }
            $this->assertAuthenticatedAs($admin);
            $this->assertEquals($tiers['Público']->id, $admin->fresh()->pricing_tier_id);
            $this->assertEquals(200, $admin->fresh()->balance);
        }
        $this->assertEquals(0, DB::table('orders')->count());
        $this->assertEquals(3, $service->tierPrices()->count());
        foreach (['Revendedor' => 77, 'Mayorista' => 65, 'Personalizado' => 91] as $name => $price) {
            $this->assertEquals($price, $service->tierPrices()->where('pricing_tier_id', $tiers[$name]->id)->value('price'));
        }
        $tiers['Personalizado']->update(['is_active' => false]);
        $this->get('/admin/pricing-tiers/'.$tiers['Personalizado']->id.'/preview')->assertNotFound();
        $client = $this->createPricingUser();
        $this->actingAs($client)->get('/admin/pricing-tiers/'.$tiers['Público']->id.'/preview')->assertForbidden();
    }

    public function test_targeted_pricing_open_purchase_tabs_refresh_quotes_without_charging(): void
    {
        [$tiers, $service] = $this->createPricingFixtures();
        $client = $this->createPricingUser(tierId: $tiers['Público']->id);
        $this->actingAs($client);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('dashboard'));
        $single = \Livewire\Livewire::withQueryParams(['service' => $service->id])
            ->test(\App\Filament\Dashboard\Pages\BuyService::class)
            ->fillForm(['input_data' => ['curp' => 'ABCD010101HYNAAA01']]);
        $batch = \Livewire\Livewire::withQueryParams(['service' => $service->code])
            ->test(\App\Filament\Dashboard\Pages\BuyBatchService::class);
        $requestKey = array_key_first($batch->get('data.requests'));
        $batch->set('data.requests.'.$requestKey.'.curp', 'ABCD010101HYNAAA01');
        $client->update(['pricing_tier_id' => $tiers['Revendedor']->id]);
        $single->call('submit')->assertSet('purchaseQuote.price', 77.0)
            ->assertSee('77.00')->assertSee('El precio cambió. Revisa el precio actualizado y confirma nuevamente.');
        $batch->call('submit')->assertSet('purchaseQuote.price', 77.0)
            ->assertSee('77.00')->assertSee('El importe cambió. Revisa el precio actualizado y confirma nuevamente.');
        $this->assertEquals(200, $client->fresh()->balance);
        $this->assertEquals(0, DB::table('orders')->count());
        $this->assertEquals(0, DB::table('transactions')->count());
    }

}