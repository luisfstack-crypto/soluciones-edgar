<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class DocMxOrderStatusTest extends TestCase
{
    private const SECRET = 'docmx-test-signing-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.docmx_status_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]]);
        DB::setDefaultConnection('docmx_status_test');
        self::assertSame(':memory:', DB::connection()->getDatabaseName());

        Env::getRepository()->set('DOCMX_WEBHOOK_SECRET', self::SECRET);
        Http::preventStrayRequests();

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('service_id')->nullable();
            $table->json('input_data')->nullable();
            $table->string('status')->default('pending');
            $table->string('docmx_order_id')->nullable()->unique();
            $table->string('result_file_path')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        // Keep the creation hook and isolate status persistence from billing and notifications.
        Order::flushEventListeners();
        Order::clearBootedModels();
        new Order();
        Event::fake(['eloquent.updated: ' . Order::class]);
    }

    protected function tearDown(): void
    {
        DB::purge('docmx_status_test');
        Env::getRepository()->clear('DOCMX_WEBHOOK_SECRET');

        parent::tearDown();
    }

    public static function statuses(): array
    {
        return [
            ['pending', 'pending'],
            ['En Proceso', 'processing'],
            ['in_progress', 'processing'],
            ['started', 'processing'],
            ['en_proceso', 'processing'],
            ['processing', 'processing'],
            ['completed', 'completed'],
            ['finished', 'completed'],
            ['rejected', 'rejected'],
            ['failed', 'rejected'],
            ['cancelled', 'rejected'],
        ];
    }

    #[DataProvider('statuses')]
    public function test_creation_parses_nested_response_and_persists_status_and_provider_id(string $status, string $expected): void
    {
        Http::fake(['*/api/b2b/orders' => Http::response([
            'docmx_order_id' => ' ',
            'Data' => ['ID' => 'provider-42', 'Status' => strtoupper($status)],
        ], 201)]);

        $order = DB::transaction(function (): Order {
            $order = new Order(['status' => 'pending', 'input_data' => []]);
            $order->setRelation('service', new Service(['code' => 'test-service', 'form_schema' => []]));
            $order->save();

            Http::assertNothingSent();

            return $order;
        });

        self::assertSame($expected, $order->fresh()->status);
        self::assertSame('provider-42', $order->fresh()->docmx_order_id);
        self::assertSame(1, Order::count());
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['external_order_id'] === (string) $order->id);
    }

    public static function terminalStatuses(): array
    {
        return [
            ['order.finished', 'completed'],
            ['order.cancelled', 'rejected'],
        ];
    }

    #[DataProvider('terminalStatuses')]
    public function test_webhook_advances_orders_and_ignores_stale_and_conflicting_events(string $event, string $terminal): void
    {
        $orderId = DB::table('orders')->insertGetId(['status' => 'pending']);
        $this->sendWebhook(['data' => [
            'externalOrderId' => (string) $orderId,
            'orderId' => 'provider-42',
            'status' => 'In-Progress',
        ]])->assertOk();
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'processing', 'docmx_order_id' => 'provider-42']);

        $this->sendWebhook(['external_order_id' => $orderId, 'event' => 'order.pending'])->assertOk();
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'processing']);

        $this->sendWebhook(['event' => $event, 'data' => ['order_id' => 'provider-42']])->assertOk();
        $this->sendWebhook(['event' => 'order.processing', 'external_order_id' => $orderId])->assertOk();
        $this->sendWebhook(['event' => 'order.pending', 'external_order_id' => $orderId])->assertOk();
        $this->sendWebhook([
            'event' => $terminal === 'completed' ? 'order.failed' : 'order.completed',
            'external_order_id' => $orderId,
        ])->assertOk();

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => $terminal]);
    }

    public function test_webhook_rejection_preserves_provider_diagnostics_and_exposes_a_clean_client_reason(): void
    {
        Log::spy();
        $orderId = DB::table('orders')->insertGetId(['status' => 'processing']);
        $providerError = 'Bot Actas Datos: «CFE no reconoce ese número de servicio.» — fallada sola (cfeDatosBotWorker)';

        $this->sendWebhook([
            'event' => 'order.rejected',
            'external_order_id' => $orderId,
            'error_message' => $providerError,
        ])->assertOk();

        $order = Order::findOrFail($orderId);
        self::assertSame('rejected', $order->status);
        self::assertSame('Error DocMX: ' . $providerError, $order->admin_notes);
        self::assertSame('CFE no reconoce ese número de servicio.', $order->client_notes);
        Log::shouldHaveReceived('warning')->once()->with('DocMX rejected the order.', [
            'order_id' => $orderId,
            'provider_error' => $providerError,
        ]);
    }

    public function test_creation_response_cannot_overwrite_a_webhook_that_arrives_first(): void
    {
        Http::fake(['*/api/b2b/orders' => function ($request) {
            $this->sendWebhook([
                'external_order_id' => $request['external_order_id'],
                'event' => 'order.completed',
            ])->assertOk();

            return Http::response(['data' => ['id' => 'provider-42', 'status' => 'processing']]);
        }]);

        $order = new Order(['status' => 'pending', 'input_data' => []]);
        $order->setRelation('service', new Service(['code' => 'test-service', 'form_schema' => []]));
        $order->save();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id, 'status' => 'completed', 'docmx_order_id' => 'provider-42',
        ]);
    }

    public function test_submission_persists_provider_id_and_status_before_a_failed_download(): void
    {
        Log::spy();
        $storage = Storage::fake('s3');
        $url = 'https://example.test/result.pdf?token=private-token';
        $payload = ['data' => ['id' => 'provider-42', 'status' => 'completed', 'document_url' => $url]];
        Http::fake([
            '*/api/b2b/orders' => Http::response($payload, 201),
            '*/api/b2b/orders/provider-42' => Http::response($payload),
            $url => Http::sequence()->push('private-token', 503)->push('%PDF-1.7'),
        ]);

        $order = new Order(['status' => 'pending', 'input_data' => []]);
        $order->setRelation('service', new Service(['code' => 'test-service', 'form_schema' => []]));
        $order->save();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'docmx_order_id' => 'provider-42',
            'status' => 'completed',
            'result_file_path' => null,
        ]);
        Log::shouldHaveReceived('error')->once()->with('Could not retrieve or store the DocMX result document.', [
            'order_id' => $order->id,
            'exception_type' => \Illuminate\Http\Client\RequestException::class,
        ]);

        $this->artisan('docmx:sync-orders', ['--apply' => true])->assertSuccessful();
        $storage->assertExists($order->fresh()->result_file_path);
        self::assertSame('provider-42', $order->fresh()->docmx_order_id);
    }

    public function test_webhook_persists_provider_id_and_status_when_storage_fails(): void
    {
        Log::spy();
        $url = 'https://example.test/result.pdf';
        $id = DB::table('orders')->insertGetId(['status' => 'pending']);
        $payload = ['data' => [
            'external_order_id' => $id,
            'id' => 'provider-42',
            'status' => 'completed',
            'document_url' => $url,
        ]];
        Http::fake([
            $url => Http::response('%PDF-1.7'),
            '*/api/b2b/orders/provider-42' => Http::response($payload),
        ]);
        $filesystem = Storage::getFacadeRoot();
        $disk = \Mockery::mock(\Illuminate\Filesystem\FilesystemAdapter::class);
        $disk->shouldReceive('put')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('s3')->once()->andReturn($disk);

        $this->sendWebhook($payload)->assertOk();
        $this->assertDatabaseHas('orders', [
            'id' => $id,
            'docmx_order_id' => 'provider-42',
            'status' => 'completed',
            'result_file_path' => null,
        ]);
        Log::shouldHaveReceived('error')->once()->with('Could not retrieve or store the DocMX result document.', [
            'order_id' => $id,
            'exception_type' => \RuntimeException::class,
        ]);

        Storage::swap($filesystem);
        $storage = Storage::fake('s3');
        $this->artisan('docmx:sync-orders', ['--apply' => true])->assertSuccessful();
        $storage->assertExists(Order::findOrFail($id)->result_file_path);
    }

    public function test_successful_submission_without_provider_id_stays_pending_for_manual_reconciliation(): void
    {
        Log::spy();
        Http::fake(['*/api/b2b/orders' => Http::response([
            'data' => ['id' => '  ', 'status' => 'rejected', 'message' => 'private-token'],
            'document_url' => 'https://example.test/?token=private-token',
        ], 202)]);

        $order = new Order(['status' => 'pending', 'input_data' => []]);
        $order->setRelation('service', new Service(['code' => 'test-service', 'form_schema' => []]));
        $order->save();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'docmx_order_id' => null,
            'status' => 'pending',
            'admin_notes' => 'DocMX no devolvió un ID de pedido. Se requiere conciliación manual.',
            'result_file_path' => null,
        ]);
        Log::shouldHaveReceived('warning')->once()->with(
            'DocMX returned a successful submission without a provider order ID. Manual reconciliation required.',
            ['order_id' => $order->id, 'http_status' => 202, 'response_keys' => ['data', 'document_url']],
        );
        Log::shouldNotHaveReceived('info');
        Http::assertSentCount(1);
    }

    public function test_unmatched_payload_is_logged_without_secrets_and_does_not_update_orders(): void
    {
        Log::spy();
        $orderId = DB::table('orders')->insertGetId(['status' => 'pending', 'docmx_order_id' => 'provider-42']);

        $this->sendWebhook([
            'event' => 'order.processing',
            'external_order_id' => $orderId + 1,
            'order_id' => 'provider-42',
            'token' => 'private-token',
            'document_url' => 'https://example.test/?token=private-token',
        ])->assertNotFound();

        $context = [
            'local_order_id' => $orderId + 1,
            'has_docmx_order_id' => true,
            'status' => 'processing',
        ];
        Log::shouldHaveReceived('info')->once()->with('DocMX webhook payload received.', $context);
        Log::shouldHaveReceived('warning')->once()->with('DocMX webhook did not match a local order.', $context);
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'pending']);
    }

    public function test_completed_webhook_stores_the_document_once(): void
    {
        $storage = Storage::fake('s3');
        $url = 'https://example.test/result.pdf';
        Http::fake([$url => Http::response('%PDF-1.7')]);
        $orderId = DB::table('orders')->insertGetId(['status' => 'processing']);
        $payload = ['data' => [
            'status' => 'completed',
            'external_order_id' => $orderId,
            'document_url' => $url,
        ]];

        $this->sendWebhook($payload)->assertOk();
        $this->sendWebhook($payload)->assertOk();

        $order = Order::findOrFail($orderId);
        self::assertSame('completed', $order->status);
        $storage->assertExists($order->result_file_path);
        Http::assertSentCount(1);
    }

    public function test_webhook_rejects_an_invalid_signature_before_logging_payload_details(): void
    {
        Log::spy();
        $orderId = DB::table('orders')->insertGetId(['status' => 'pending']);

        $this->postJson('/webhook/docmx', [
            'external_order_id' => $orderId,
            'event' => 'order.processing',
        ], ['X-DocMX-Signature' => 'invalid'])->assertUnauthorized();

        Log::shouldHaveReceived('warning')->once()->with('DocMX webhook signature is invalid.');
        Log::shouldNotHaveReceived('info');
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'pending']);
    }

    public function test_sync_previews_by_default_and_updates_only_matched_active_orders_on_apply(): void
    {
        $orderId = DB::table('orders')->insertGetId(['status' => 'pending', 'docmx_order_id' => 'provider-42']);
        $legacyId = DB::table('orders')->insertGetId(['status' => 'pending']);
        $emptyId = DB::table('orders')->insertGetId(['status' => 'pending', 'docmx_order_id' => '']);
        $whitespaceId = DB::table('orders')->insertGetId(['status' => 'processing', 'docmx_order_id' => " \t"]);
        $completedId = DB::table('orders')->insertGetId(['status' => 'completed', 'docmx_order_id' => 'other', 'result_file_path' => 'existing.pdf']);
        Http::fake(['*/api/b2b/orders/provider-42' => Http::response([
            'data' => ['id' => 'provider-42', 'status' => 'started'],
        ])]);

        $this->artisan('docmx:sync-orders')
            ->expectsOutput('Skipped 3 active order(s) without a stored DocMX order ID.')
            ->assertSuccessful();
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'pending']);
        $this->artisan('docmx:sync-orders', ['--apply' => true])->assertSuccessful();
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'processing']);
        $this->assertDatabaseHas('orders', ['id' => $legacyId, 'status' => 'pending']);
        $this->assertDatabaseHas('orders', ['id' => $emptyId, 'status' => 'pending']);
        $this->assertDatabaseHas('orders', ['id' => $whitespaceId, 'status' => 'processing']);
        $this->assertDatabaseHas('orders', ['id' => $completedId, 'status' => 'completed']);
        Http::assertSentCount(2);
    }

    public function test_transient_submission_errors_do_not_reject_orders(): void
    {
        foreach ([408, 429, 500, 502, 503] as $code) {
            Http::fake(['*/api/b2b/orders' => Http::response(['status' => 'failed'], $code)]);
            $order = new Order(['status' => 'pending', 'input_data' => []]);
            $order->setRelation('service', new Service(['code' => 'test-service', 'form_schema' => []]));
            $order->save();
            self::assertSame('pending', $order->fresh()->status);
        }

        Http::fake(['*/api/b2b/orders' => Http::failedConnection()]);
        $order = new Order(['status' => 'pending', 'input_data' => []]);
        $order->setRelation('service', new Service(['code' => 'test-service', 'form_schema' => []]));
        $order->save();
        self::assertSame('pending', $order->fresh()->status);
    }

    public function test_sync_recovers_missing_document_for_completed_order(): void
    {
        $storage = Storage::fake('s3');
        $url = 'https://example.test/result.pdf';
        $id = DB::table('orders')->insertGetId(['status' => 'completed', 'docmx_order_id' => 'provider-42']);
        Http::fake([
            '*/api/b2b/orders/provider-42' => Http::response([
                'data' => ['id' => 'provider-42', 'status' => 'completed', 'document_url' => $url],
            ]),
            $url => Http::response('%PDF-1.7'),
        ]);

        $this->artisan('docmx:sync-orders')->assertSuccessful();
        self::assertNull(Order::findOrFail($id)->result_file_path);
        $this->artisan('docmx:sync-orders', ['--apply' => true])->assertSuccessful();
        $order = Order::findOrFail($id);
        self::assertSame('completed', $order->status);
        $storage->assertExists($order->result_file_path);
        $this->artisan('docmx:sync-orders', ['--apply' => true])->assertSuccessful();
        Http::assertSentCount(3);
    }

    private function sendWebhook(array $payload): TestResponse
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        return $this->call('POST', '/webhook/docmx', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_DOCMX_SIGNATURE' => 'sha256=' . hash_hmac('sha256', $body, self::SECRET),
        ], content: $body);
    }
}
