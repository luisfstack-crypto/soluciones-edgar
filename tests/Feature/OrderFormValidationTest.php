<?php

namespace Tests\Feature;

use App\Filament\Dashboard\Pages\BuyBatchService;
use App\Filament\Dashboard\Pages\BuyService;
use App\Filament\Dashboard\Resources\OrderResource\Pages\ListOrders;
use App\Filament\Exports\OrderExporter;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Mail\OrderCompleted;
use App\Mail\OrderRejected;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Filament\Actions\Exports\Models\Export;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Livewire\DatabaseNotifications;
use Filament\Notifications\Notification;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class OrderFormValidationTest extends TestCase
{
    private const RAW_REJECTION = 'Error DocMX: Bot Actas Datos: «CFE no reconoce ese número de servicio.» — fallada sola (cfeDatosBotWorker)';

    private const CLIENT_REASON = 'CFE no reconoce ese número de servicio.';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.connections.order_form_validation_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
        ]);
        DB::purge('order_form_validation_test');
        DB::setDefaultConnection('order_form_validation_test');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->default('Test User');
            $table->string('email')->default('test@example.test');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->default('password');
            $table->decimal('balance', 10, 2)->default(0);
            $table->boolean('is_admin')->default(false);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->nullable();
            $table->string('name')->default('Test Service');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(60);
            $table->decimal('cost', 10, 2)->default(0);
            $table->string('processing_time')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('has_schedule')->default(false);
            $table->json('schedule_days')->nullable();
            $table->time('schedule_start')->nullable();
            $table->time('schedule_end')->nullable();
            $table->boolean('is_maintenance')->default(false);
            $table->string('maintenance_message')->nullable();
            $table->json('form_schema')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('service_id');
            $table->json('input_data')->nullable();
            $table->string('status')->default('pending');
            $table->string('result_file_path')->nullable();
            $table->text('admin_notes')->nullable();
            $table->decimal('price_at_purchase', 10, 2)->default(0);
            $table->decimal('service_cost_snapshot', 10, 2)->nullable();
            $table->decimal('service_price_snapshot', 10, 2)->nullable();
            $table->string('batch_id')->nullable();
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('type');
            $table->decimal('amount', 10, 2);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description');
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('description')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_17_000003_add_order_settlement_safety.php'))->up();
    }

    public function test_safety_repeated_submission_charges_only_once(): void
    {
        $docMx = Mockery::mock('overload:App\Services\DocMxService');
        $docMx->shouldReceive('normalizeFormData')->andReturnUsing(fn ($code, $data) => $data);
        $docMx->shouldReceive('missingFields')->andReturn([]);
        $docMx->shouldReceive('buildFormData')->andReturn([]);
        $docMx->shouldReceive('createOrder')->once()->andThrow(new \RuntimeException('Unavailable'));
        (require database_path('migrations/2026_12_17_000001_create_pricing_tiers.php'))->up();
        (require database_path('migrations/2026_12_19_000001_add_service_tier_price_overrides.php'))->up();
        $tier = \App\Models\PricingTier::create(['name' => 'Default', 'base_discount_pct' => 20, 'is_default' => true]);
        $user = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'balance' => 100, 'is_admin' => false]);
        $service = Service::create(['code' => 'localizar-nss', 'price' => 12.50]);
        $this->actingAs($user);
        $page = app(BuyService::class);
        $page->service = $service;
        $page->purchaseQuote = ['service_id' => $service->id] + app(\App\Services\PricingService::class)->quote($service, $user);
        $page->form->fill(['input_data' => ['curp' => 'ABCD010101HYNAAA01']]);
        $service->update(['price' => 15]);
        $page->submit();
        $this->assertSame(0, Order::count());
        $this->assertEquals(100, $user->fresh()->balance);
        $service->update(['price' => 12.50]);
        $page->submit();
        $this->assertSame(0, Order::count());
        $page->submit();
        $duplicatePage = app(BuyService::class);
        $duplicatePage->service = $service;
        $duplicatePage->purchaseQuote = $page->purchaseQuote;
        $duplicatePage->form->fill(['input_data' => ['curp' => 'ABCD010101HYNAAA01']]);
        $duplicatePage->submit();

        // Simulate a provider completing the original order before the browser retries.
        DB::table('orders')->update(['status' => 'completed']);
        $page->submit();

        $this->assertEquals(1, Order::count());
        $this->assertEquals(90, $user->fresh()->balance);
        $this->assertEquals(1, DB::table('transactions')->where('type', 'purchase')->count());
        $this->assertNotNull(Order::first()->idempotency_key);
        $this->assertEquals(10, Order::first()->price_at_purchase);
        $this->assertEquals($tier->id, Order::first()->pricing_tier_id);
        $this->assertEquals(12.50, Order::first()->service_price_snapshot);
    }

    public function test_safety_batch_retry_and_permanent_failure_settle_once(): void
    {
        $docMx = Mockery::mock('overload:App\Services\DocMxService');
        $docMx->shouldReceive('normalizeFormData')->andReturnUsing(fn ($code, $data) => $data);
        $docMx->shouldReceive('missingFields')->andReturn([]);
        $docMx->shouldReceive('buildFormData')->andReturn([]);
        $docMx->shouldReceive('createOrder')->once()->andThrow(new \RuntimeException('Unavailable'));
        $user = User::create(['balance' => 70]);
        $service = Service::create(['code' => 'localizar-nss', 'price' => 10]);
        $snapshot = ['price_at_purchase' => 10];
        $makeJob = function ($id) use ($user, $service, $snapshot) {
            DB::table('batch_order_settlements')->insert([
                'id' => $id, 'user_id' => $user->id, 'service_id' => $service->id, 'amount' => 10,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return new \App\Jobs\ProcessBatchOrderJob($user, $service, ['curp' => 'SECRET'], $snapshot, $id);
        };
        $first = $makeJob((string) \Illuminate\Support\Str::uuid());
        $second = $makeJob((string) \Illuminate\Support\Str::uuid());
        $duplicate = $makeJob((string) \Illuminate\Support\Str::uuid());
        $first->handle();
        $first->handle();
        $first->failed(new \RuntimeException('SECRET'));
        $second->failed(new \RuntimeException('SECRET'));
        $second->failed(new \RuntimeException('SECRET'));
        $second->handle();
        $duplicate->handle();
        $duplicate->handle();

        $this->assertEquals(1, Order::count());
        $this->assertEquals(90, $user->fresh()->balance);
        $this->assertEquals(2, DB::table('transactions')->where('type', 'refund')->count());
        $this->assertDatabaseHas('batch_order_settlements', ['id' => $first->settlementId, 'status' => 'ordered']);
        $this->assertDatabaseHas('batch_order_settlements', ['id' => $second->settlementId, 'status' => 'refunded']);
        $this->assertDatabaseHas('batch_order_settlements', ['id' => $duplicate->settlementId, 'status' => 'refunded']);
    }

    public function test_safety_cancelled_batch_refunds_once(): void
    {
        $user = User::create(['balance' => 90]);
        $service = Service::create(['price' => 10]);
        $id = (string) \Illuminate\Support\Str::uuid();
        DB::table('batch_order_settlements')->insert([
            'id' => $id, 'user_id' => $user->id, 'service_id' => $service->id, 'amount' => 10,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $batch = Mockery::mock(\Illuminate\Bus\Batch::class);
        $batch->shouldReceive('cancelled')->once()->andReturn(true);
        $repository = Mockery::mock(\Illuminate\Bus\BatchRepository::class);
        $repository->shouldReceive('find')->with('cancelled-batch')->once()->andReturn($batch);
        $this->app->instance(\Illuminate\Bus\BatchRepository::class, $repository);

        $job = new \App\Jobs\ProcessBatchOrderJob($user, $service, ['curp' => 'SECRET'], null, $id);
        $job->withBatchId('cancelled-batch');
        $job->handle();
        $job->handle();

        $this->assertEquals(100, $user->fresh()->balance);
        $this->assertEquals(1, DB::table('transactions')->where('type', 'refund')->count());
        $this->assertEquals(0, Order::count());
    }

    public function test_safety_rejection_and_stale_transition_refund_once(): void
    {
        $user = User::create(['balance' => 90]);
        $service = Service::create(['price' => 10]);
        $id = DB::table('orders')->insertGetId([
            'user_id' => $user->id, 'service_id' => $service->id, 'status' => 'pending', 'price_at_purchase' => 10,
        ]);
        $order = Order::findOrFail($id);
        $stale = Order::findOrFail($id);
        $order->update(['status' => 'rejected']);
        $stale->update(['status' => 'rejected']);

        try {
            $stale->update(['status' => 'processing']);
            $this->fail('Terminal transition should fail.');
        } catch (ValidationException) {
            $this->assertEquals('rejected', $order->fresh()->status);
        }

        $order->delete();
        $this->assertEquals(100, $user->fresh()->balance);
        $this->assertEquals(1, DB::table('transactions')->where('type', 'refund')->count());
    }

    public function test_safety_refund_failure_rolls_back_rejection(): void
    {
        $user = User::create(['balance' => 90]);
        $service = Service::create(['price' => 10]);
        $id = DB::table('orders')->insertGetId([
            'user_id' => $user->id, 'service_id' => $service->id, 'status' => 'pending', 'price_at_purchase' => 10,
        ]);
        \App\Models\Transaction::creating(function () {
            throw new \RuntimeException('Ledger unavailable');
        });

        try {
            Order::findOrFail($id)->update(['status' => 'rejected']);
            $this->fail('Refund failure should abort rejection.');
        } catch (\RuntimeException $exception) {
            $this->assertEquals('Ledger unavailable', $exception->getMessage());
        }

        $this->assertEquals('pending', Order::findOrFail($id)->status);
        $this->assertEquals(90, $user->fresh()->balance);
        $this->assertEquals(0, DB::table('transactions')->count());
    }

    public function test_existing_rejection_is_clean_in_client_views_and_exports_and_raw_in_admin(): void
    {
        $this->withoutVite();
        (require database_path('migrations/2026_02_19_233129_create_banners_table.php'))->up();
        (require database_path('migrations/2026_12_18_000000_add_announcement_acknowledgements.php'))->up();
        $user = User::create(['email_verified_at' => now()])->refresh();
        $service = Service::create(['name' => 'Recibo CFE']);
        $order = Order::findOrFail(DB::table('orders')->insertGetId([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'status' => 'rejected',
            'admin_notes' => self::RAW_REJECTION,
        ]));

        foreach ([
            'Pedido Rechazado' => 'Tu pedido de Recibo CFE ha sido rechazado.',
            'Pedido Rechazado y Reembolsado' => 'Tu pedido de Recibo CFE no pudo ser completado. Hemos reembolsado $10 a tu cuenta.',
        ] as $title => $body) {
            Notification::make()->title($title)->body($body . ' Motivo: ' . self::RAW_REJECTION)->sendToDatabase($user);
        }

        $this->actingAs($user)->get('/app/orders')->assertOk()->assertSee(self::CLIENT_REASON)
            ->assertDontSee('cfeDatosBotWorker');

        Filament::setCurrentPanel(Filament::getPanel('dashboard'));
        Livewire::test(ListOrders::class)
            ->mountTableAction('view', $order)
            ->assertSee('Motivo del rechazo')
            ->assertSee(self::CLIENT_REASON)
            ->assertDontSee('cfeDatosBotWorker');
        Livewire::test(DatabaseNotifications::class)
            ->assertSee('ha sido rechazado. Motivo: ' . self::CLIENT_REASON)
            ->assertSee('a tu cuenta. Motivo: ' . self::CLIENT_REASON)
            ->assertDontSee('cfeDatosBotWorker');

        $columnMap = collect(OrderExporter::getColumns())->mapWithKeys(
            fn ($column): array => [$column->getName() => $column->getLabel()],
        )->all();
        $exporter = new OrderExporter(new Export(), $columnMap, []);
        $row = array_combine(array_keys($columnMap), $exporter($order));
        self::assertSame(self::CLIENT_REASON, $row['client_notes']);
        self::assertStringNotContainsString('cfeDatosBotWorker', implode(' ', $row));

        (new OrderRejected($order))->assertSeeInHtml(self::CLIENT_REASON)->assertDontSeeInHtml('cfeDatosBotWorker');
        $completedOrder = clone $order;
        $completedOrder->status = 'completed';
        (new OrderCompleted($completedOrder))->assertSeeInHtml(self::CLIENT_REASON)->assertDontSeeInHtml('cfeDatosBotWorker');

        $admin = User::create(['email' => 'admin@example.test', 'email_verified_at' => now(), 'is_admin' => true])->refresh();
        $this->actingAs($admin)->get("/admin/orders/{$order->id}/edit")
            ->assertOk()
            ->assertSee('cfeDatosBotWorker');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditOrder::class, ['record' => $order->id])
            ->assertFormSet(['admin_notes' => self::RAW_REJECTION]);
        self::assertSame(self::RAW_REJECTION, $order->fresh()->admin_notes);
        self::assertStringContainsString(self::RAW_REJECTION, $user->notifications()->firstOrFail()->data['body']);
    }

    public function test_rejection_delivers_clean_notification_and_email(): void
    {
        Mail::fake();
        $user = User::create(['balance' => 90, 'email' => 'client@example.test']);
        $service = Service::create(['name' => 'Recibo CFE']);

        foreach ([0, 10] as $price) {
            $order = Order::findOrFail(DB::table('orders')->insertGetId([
                'user_id' => $user->id, 'service_id' => $service->id, 'status' => 'pending', 'price_at_purchase' => $price,
            ]));
            $order->update(['status' => 'rejected', 'admin_notes' => self::RAW_REJECTION]);
        }

        $notifications = $user->notifications()->get()->pluck('data.body', 'data.title');
        self::assertSame('Tu pedido de Recibo CFE ha sido rechazado. Motivo: ' . self::CLIENT_REASON, $notifications['Pedido Rechazado']);
        self::assertSame('Tu pedido de Recibo CFE no pudo ser completado. Hemos reembolsado $10 a tu cuenta. Motivo: ' . self::CLIENT_REASON, $notifications['Pedido Rechazado y Reembolsado']);
        Mail::assertSentCount(2);
        Mail::assertSent(OrderRejected::class, fn (OrderRejected $mail): bool => $mail->hasTo($user->email));
        $this->assertDatabaseCount('transactions', 1);
        $this->assertEquals(100, $user->fresh()->balance);
    }

    public function test_safety_adjustment_uses_current_balance_and_ledger(): void
    {
        $user = User::create(['balance' => 50]);
        User::findOrFail($user->id)->addBalance(20, 'deposit', 'Deposit');
        $user->adjustBalance(-10, 'Manual debit');
        $user->adjustBalance(5, 'Manual credit');
        $this->assertEquals(65, $user->fresh()->balance);
        $this->assertDatabaseHas('transactions', ['type' => 'purchase', 'amount' => -10]);
        $this->assertDatabaseHas('transactions', ['type' => 'deposit', 'amount' => 5]);
    }

    public function test_safety_balance_edit_field_is_disabled_and_not_dehydrated(): void
    {
        $page = app(\App\Filament\Resources\UserResource\Pages\ManageUsers::class);
        $form = \App\Filament\Resources\UserResource::form(\Filament\Forms\Form::make($page));
        $balance = collect($form->getFlatComponents())->first(
            fn ($component) => $component instanceof TextInput && $component->getName() === 'balance'
        );

        $this->assertNotNull($balance);
        $this->assertTrue($balance->isDisabled());
        $this->assertFalse($balance->isDehydrated());

        $table = \App\Filament\Resources\UserResource::table(\Filament\Tables\Table::make($page));
        $action = $table->getAction('adjustBalance');
        $this->assertNotNull($action);
        $user = User::create(['balance' => 50]);
        $action->getActionFunction()($user, ['amount' => 20, 'description' => 'Manual credit']);
        $this->assertEquals(70, $user->fresh()->balance);
        $this->assertDatabaseHas('transactions', ['type' => 'deposit', 'amount' => 20]);
    }

    public function test_safety_batch_failure_logging_omits_customer_input(): void
    {
        $user = User::create(['balance' => 90]);
        $service = Service::create(['price' => 10]);
        $id = (string) \Illuminate\Support\Str::uuid();
        DB::table('batch_order_settlements')->insert([
            'id' => $id, 'user_id' => $user->id, 'service_id' => $service->id, 'amount' => 10,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        \Illuminate\Support\Facades\Log::shouldReceive('error')->once()->with(
            'Batch order processing error.',
            Mockery::on(fn ($context) => $context['error_code'] === 'batch_order_permanently_failed'
                && ! str_contains(json_encode($context), 'CUSTOMER_SECRET'))
        );
        $job = new \App\Jobs\ProcessBatchOrderJob($user, $service, ['curp' => 'CUSTOMER_SECRET'], null, $id);
        $job->failed(new \RuntimeException('CUSTOMER_SECRET'));
        $this->assertEquals(100, $user->fresh()->balance);
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection(config('database.default'));
        DB::purge('order_form_validation_test');

        parent::tearDown();
    }

    public function test_buy_service_rejects_missing_lugar_emision_before_creating_order(): void
    {
        $user = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'balance' => 100, 'is_admin' => false]);
        $service = Service::create([
            'code' => 'csf-curp-clon',
            'form_schema' => [
                ['name' => 'curp', 'label' => 'CURP', 'required' => true],
                ['name' => 'lugarEmision', 'label' => 'Lugar', 'required' => true],
            ],
        ]);
        $this->actingAs($user);

        $page = app(BuyService::class);
        $page->service = $service;
        $page->form->fill(['input_data' => ['curp' => 'ABCD010101HYNAAA01', 'lugarEmision' => null]]);

        try {
            $page->submit();
            $this->fail('Expected validation to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('data.input_data.lugarEmision', $exception->errors());
        }

        $this->assertSame(0, Order::count());
    }

    public function test_buy_service_renders_dynamic_custom_field_types_and_options(): void
    {
        $user = User::create([
            'name' => 'Buyer',
            'email' => 'buyer@example.test',
            'balance' => 100,
            'is_admin' => false,
        ]);
        $this->actingAs($user);

        $service = Service::create([
            'form_schema' => [
                ['name' => 'short_text', 'label' => 'Texto', 'required' => false],
                [
                    'name' => 'user_name',
                    'label' => 'Nombre',
                    'autofill' => 'user_name',
                    'placeholder' => 'Nombre completo',
                ],
                ['name' => 'long_text', 'label' => 'Detalles', 'type' => 'textarea'],
                ['name' => 'quantity', 'label' => 'Cantidad', 'type' => 'number'],
                ['name' => 'birth_date', 'label' => 'Fecha', 'type' => 'date'],
                [
                    'name' => 'color',
                    'label' => 'Color',
                    'type' => 'select',
                    'options_source' => 'custom',
                    'options' => ['Rojo', 'Azul'],
                    'searchable' => false,
                ],
                [
                    'name' => 'state',
                    'label' => 'Estado',
                    'type' => 'select',
                    'options_source' => 'estados_mexico',
                ],
            ],
        ]);
        $page = app(BuyService::class);
        $page->service = $service;
        $fields = $page->form->getFlatFields();

        $this->assertInstanceOf(TextInput::class, $fields['input_data.short_text']);
        $this->assertSame('Buyer', $fields['input_data.user_name']->getDefaultState());
        $this->assertSame('Nombre completo', $fields['input_data.user_name']->getPlaceholder());
        $this->assertInstanceOf(Textarea::class, $fields['input_data.long_text']);
        $this->assertInstanceOf(TextInput::class, $fields['input_data.quantity']);
        $this->assertInstanceOf(DatePicker::class, $fields['input_data.birth_date']);
        $this->assertInstanceOf(Select::class, $fields['input_data.color']);
        $this->assertSame(['Rojo' => 'Rojo', 'Azul' => 'Azul'], $fields['input_data.color']->getOptions());
        $this->assertFalse($fields['input_data.color']->isSearchable());
        $this->assertTrue($fields['input_data.color']->isPreloaded());
        $this->assertInstanceOf(Select::class, $fields['input_data.state']);
        $this->assertCount(32, $fields['input_data.state']->getOptions());
        $this->assertSame('Ciudad de México', $fields['input_data.state']->getOptions()['Ciudad de México']);
        $this->assertSame('Yucatán', $fields['input_data.state']->getOptions()['Yucatán']);
    }

    public function test_order_with_missing_lugar_emision_is_rejected_without_calling_docmx_and_refunded(): void
    {
        $docMx = Mockery::mock('overload:App\Services\DocMxService');
        $docMx->shouldReceive('missingFields')->andReturn(['lugarEmision']);
        $docMx->shouldReceive('normalizeFormData')->andReturnUsing(
            fn (string $serviceCode, array $formData): array => $formData
        );
        $docMx->shouldReceive('canonicalFieldName')->andReturnUsing(
            fn (string $serviceCode, string $fieldName): string =>
                strcasecmp($fieldName, 'lugarEmision') === 0 ? 'lugarEmision' : $fieldName
        );
        $docMx->shouldReceive('canonicalFields')->with('csf-curp-clon')->andReturn(['curp', 'lugarEmision']);
        $docMx->shouldNotReceive('createOrder');

        $user = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'balance' => 100, 'is_admin' => false]);
        $service = Service::create([
            'code' => 'csf-curp-clon',
            'price' => 60,
            'form_schema' => [
                ['name' => 'curp', 'label' => 'CURP', 'required' => true],
                ['name' => 'lugarEmision', 'label' => 'Lugar', 'required' => false],
            ],
        ]);
        $this->actingAs($user);

        $order = Order::create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'input_data' => ['curp' => 'ABCD010101HYNAAA01'],
            'status' => 'pending',
            'price_at_purchase' => 60,
        ]);

        $this->assertSame('rejected', $order->fresh()->status);
        $this->assertSame(100.0, (float) $user->fresh()->balance);
        $this->assertDatabaseHas('transactions', ['type' => 'refund', 'amount' => 60]);
    }

    public function test_order_normalizes_lugaremision_before_sending_to_docmx(): void
    {
        $docMx = Mockery::mock('overload:App\Services\DocMxService');
        $docMx->shouldReceive('missingFields')->andReturn([]);
        $docMx->shouldReceive('normalizeFormData')->andReturnUsing(
            fn (string $serviceCode, array $formData): array => [
                'curp' => $formData['curp'],
                'lugarEmision' => $formData['lugaremision'],
            ]
        );
        $docMx->shouldReceive('canonicalFieldName')->andReturnUsing(
            fn (string $serviceCode, string $fieldName): string =>
                strcasecmp($fieldName, 'lugarEmision') === 0
                    ? 'lugarEmision'
                    : $fieldName
        );
        $docMx->shouldReceive('canonicalFields')->with('csf-curp-clon')->andReturn(['curp', 'lugarEmision']);
        $docMx->shouldReceive('buildFormData')->andReturnUsing(
            fn (string $serviceCode, array $formData): array => $formData
        );
        $docMx->shouldReceive('createOrder')
            ->once()
            ->with(
                'csf-curp-clon',
                ['curp' => 'ABCD010101HYNAAA01', 'lugarEmision' => 'Cuauhtémoc, Ciudad de México'],
                Mockery::type('string')
            )
            ->andReturn(Http::response(['accepted' => true], 200));

        $user = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'balance' => 100, 'is_admin' => false]);
        $service = Service::create([
            'code' => 'csf-curp-clon',
            'price' => 60,
            'form_schema' => [
                ['name' => 'curp', 'label' => 'CURP', 'required' => true],
                ['name' => 'lugaremision', 'label' => 'Lugar', 'required' => true],
            ],
        ]);
        $this->actingAs($user);

        $order = Order::create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'input_data' => [
                'curp' => 'ABCD010101HYNAAA01',
                'lugaremision' => 'Cuauhtémoc, Ciudad de México',
            ],
            'status' => 'pending',
            'price_at_purchase' => 60,
        ]);

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_recibo_cfe_sends_the_mapped_string_payload_to_docmx(): void
    {
        $docMx = Mockery::mock('overload:App\Services\DocMxService');
        $docMx->shouldReceive('normalizeFormData')->andReturnUsing(
            fn (string $serviceCode, array $formData): array => $formData
        );
        $docMx->shouldReceive('missingFields')->andReturn([]);
        $docMx->shouldReceive('canonicalFields')->with('recibo-cfe')
            ->andReturn(['cfe_number', 'nombre_titular', 'total_pagar']);
        $docMx->shouldReceive('buildFormData')
            ->with('recibo-cfe', [
                'cfe_number' => '123456789012',
                'nombre_titular' => 'PEREZ LOPEZ JUAN',
                'total_pagar' => '1250',
            ])
            ->andReturn([
                'numeroServicioCfe' => '123456789012',
                'nombreTitularCfe' => 'PEREZ LOPEZ JUAN',
                'totalPagarCfe' => '1250',
            ]);
        $docMx->shouldReceive('createOrder')
            ->once()
            ->with(
                'recibo-cfe',
                [
                    'numeroServicioCfe' => '123456789012',
                    'nombreTitularCfe' => 'PEREZ LOPEZ JUAN',
                    'totalPagarCfe' => '1250',
                ],
                Mockery::type('string')
            )
            ->andReturn(Http::response(['accepted' => true], 200));

        $user = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'balance' => 100]);
        $service = Service::create([
            'code' => 'recibo-cfe',
            'price' => 9,
            'form_schema' => [
                ['name' => 'cfe_number', 'label' => 'Número de servicio', 'required' => true],
                ['name' => 'nombre_titular', 'label' => 'Nombre del titular', 'required' => true],
                ['name' => 'total_pagar', 'label' => 'Total a pagar', 'required' => true],
            ],
        ]);

        $order = Order::create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'input_data' => [
                'cfe_number' => '123456789012',
                'nombre_titular' => 'PEREZ LOPEZ JUAN',
                'total_pagar' => '1250',
            ],
            'status' => 'pending',
            'price_at_purchase' => 9,
        ]);

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_recibo_cfe_without_name_is_rejected_and_refunded(): void
    {
        $docMx = Mockery::mock('overload:App\Services\DocMxService');
        $docMx->shouldReceive('normalizeFormData')->andReturnUsing(
            fn (string $serviceCode, array $formData): array => $formData
        );
        $docMx->shouldReceive('missingFields')->andReturn(['nombre_titular']);
        $docMx->shouldReceive('canonicalFields')->with('recibo-cfe')
            ->andReturn(['cfe_number', 'nombre_titular', 'total_pagar']);
        $docMx->shouldNotReceive('buildFormData');
        $docMx->shouldNotReceive('createOrder');

        $user = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'balance' => 100]);
        $service = Service::create([
            'code' => 'recibo-cfe',
            'price' => 9,
            'form_schema' => [
                ['name' => 'cfe_number', 'required' => true],
                ['name' => 'nombre_titular', 'required' => true],
                ['name' => 'total_pagar', 'required' => true],
            ],
        ]);

        $order = Order::create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'input_data' => [
                'cfe_number' => '123456789012',
                'total_pagar' => '1250',
            ],
            'status' => 'pending',
            'price_at_purchase' => 9,
        ]);

        $this->assertSame('rejected', $order->fresh()->status);
        $this->assertSame(100.0, (float) $user->fresh()->balance);
        $this->assertDatabaseHas('transactions', ['type' => 'refund', 'amount' => 9]);
    }

    public function test_buy_service_recibo_cfe_validates_number_and_total_fields(): void
    {
        $user = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'balance' => 100]);
        $service = Service::create([
            'code' => 'recibo-cfe',
            'price' => 9,
            'form_schema' => [
                ['name' => 'cfe_number', 'label' => 'Número de servicio', 'required' => true],
                ['name' => 'nombre_titular', 'label' => 'Nombre del titular', 'required' => true],
                ['name' => 'total_pagar', 'label' => 'Total a pagar', 'required' => true],
            ],
        ]);
        $this->actingAs($user);

        $page = app(BuyService::class);
        $page->service = $service;
        $page->form->fill([
            'input_data' => [
                'cfe_number' => '123',
                'nombre_titular' => 'Perez Lopez Juan',
                'total_pagar' => '12.50',
            ],
        ]);

        try {
            $page->submit();
            $this->fail('Expected validation to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('data.input_data.cfe_number', $exception->errors());
            $this->assertArrayHasKey('data.input_data.total_pagar', $exception->errors());
        }

        $this->assertSame(0, Order::count());
    }

    public function test_buy_batch_service_rejects_missing_lugar_emision(): void
    {
        $user = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'balance' => 100, 'is_admin' => false]);
        $service = Service::create([
            'code' => 'csf-curp-clon',
            'form_schema' => [
                ['name' => 'curp', 'label' => 'CURP', 'required' => true],
                ['name' => 'lugarEmision', 'label' => 'Lugar', 'required' => true],
            ],
        ]);
        $this->actingAs($user);

        $page = app(BuyBatchService::class);
        $page->service = $service;
        $page->form->fill([
            'requests' => [
                ['curp' => 'ABCD010101HYNAAA01', 'lugarEmision' => null],
            ],
        ]);

        try {
            $page->submit();
            $this->fail('Expected validation to fail.');
        } catch (ValidationException $exception) {
            $rawRows = $page->form->getRawState()['requests'];
            $rowKey = array_key_first($rawRows);

            $this->assertArrayHasKey(
                "data.requests.{$rowKey}.lugarEmision",
                $exception->errors()
            );
        }
    }

    public function test_batch_reserves_exact_tier_price_and_queues_immutable_snapshot(): void
    {
        (require database_path('migrations/2026_12_17_000001_create_pricing_tiers.php'))->up();
        (new \Database\Seeders\PricingTierSeeder())->run();
        (require database_path('migrations/2026_12_19_000001_add_service_tier_price_overrides.php'))->up();
        \Illuminate\Support\Facades\Bus::fake();

        $tier = \App\Models\PricingTier::where('seed_key', 'reseller')->firstOrFail();
        $user = User::create([
            'name' => 'Buyer', 'email' => 'buyer@example.test', 'balance' => 32,
            'is_admin' => false, 'pricing_tier_id' => $tier->id,
        ]);
        $service = Service::create(['code' => 'localizar-nss', 'price' => 20, 'cost' => 8]);
        app(\App\Services\PricingService::class)->saveOverride($service, $tier, 'discount_amount', 4);
        $this->actingAs($user);

        $page = app(BuyBatchService::class);
        $page->service = $service;
        $page->form->fill(['requests' => [
            ['curp' => 'ABCD010101HYNAAA01'],
            ['curp' => 'ABCD010101HYNAAA02'],
        ]]);
        $page->purchaseQuote = ['service_id' => $service->id] + app(\App\Services\PricingService::class)->quote($service, $user);
        $page->quotedQuantity = 2;

        $service->tierPrices()->where('pricing_tier_id', $tier->id)->update(['override_value' => 3]);
        $page->submit();
        $this->assertTrue($page->quoteChanged);
        $this->assertSame(17.0, $page->purchaseQuote['price']);
        $this->assertArrayHasKey('data.requests', $page->getErrorBag()->messages());
        $this->assertEquals(32, $user->fresh()->balance);
        $this->assertSame(0, DB::table('transactions')->count());

        $service->tierPrices()->where('pricing_tier_id', $tier->id)->update(['override_value' => 4]);
        $page->submit();
        $this->assertTrue($page->quoteChanged);
        $this->assertSame(16.0, $page->purchaseQuote['price']);
        $this->assertArrayHasKey('data.requests', $page->getErrorBag()->messages());
        $page->submit();

        $this->assertEquals(0, $user->fresh()->balance);
        $this->assertDatabaseHas('transactions', ['type' => 'purchase', 'amount' => -32]);
        $this->assertEquals(2, DB::table('batch_order_settlements')->where('amount', 16)->count());
        $service->tierPrices()->where('pricing_tier_id', $tier->id)->update(['override_value' => 2]);
        \Illuminate\Support\Facades\Bus::assertBatched(function ($batch) use ($tier) {
            return $batch->jobs->count() === 2 && $batch->jobs->every(
                fn ($job) => $job->pricingSnapshot['price_at_purchase'] === 16.0
                    && $job->pricingSnapshot['pricing_tier_id'] === $tier->id
            );
        });
    }

    public function test_localizar_nss_individual_form_only_submits_curp(): void
    {
        $page = app(BuyService::class);
        $page->service = new Service([
            'code' => 'localizar-nss',
            'form_schema' => [
                ['name' => 'curp', 'label' => 'CURP', 'required' => true],
                ['name' => 'nss', 'label' => 'NSS', 'required' => false],
            ],
        ]);
        $page->form->fill([
            'input_data' => [
                'curp' => 'ABCD010101HYNAAA01',
                'nss' => '12345678901',
            ],
        ]);

        $this->assertSame(
            ['curp' => 'ABCD010101HYNAAA01'],
            $page->form->getState()['input_data']
        );
    }

    public function test_localizar_nss_batch_form_only_submits_curp(): void
    {
        $page = app(BuyBatchService::class);
        $page->service = new Service(['code' => 'localizar-nss']);
        $page->form->fill([
            'requests' => [[
                'curp' => 'ABCD010101HYNAAA01',
            ]],
        ]);

        $this->assertSame(
            [['curp' => 'ABCD010101HYNAAA01']],
            array_values($page->form->getState()['requests'])
        );
    }
}
