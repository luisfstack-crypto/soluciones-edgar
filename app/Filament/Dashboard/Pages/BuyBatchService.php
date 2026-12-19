<?php

namespace App\Filament\Dashboard\Pages;

use App\Filament\Dashboard\Resources\OrderResource;
use App\Jobs\ProcessBatchOrderJob;
use App\Models\Service;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BuyBatchService extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-duplicate';

    protected static ?string $navigationLabel = 'Solicitar por lote';

    protected static ?string $title = 'Solicitar por lote';

    protected static ?string $slug = 'solicitar-por-lote';

    protected static ?string $navigationGroup = 'Operaciones';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.dashboard.pages.buy-batch-service';

    public Service $service;

    public ?array $data = [];

    #[\Livewire\Attributes\Locked]
    public array $purchaseQuote = [];

    #[\Livewire\Attributes\Locked]
    public bool $quoteChanged = false;

    #[\Livewire\Attributes\Locked]
    public int $quotedQuantity = 0;

    public function mount()
    {
        $serviceCode = (string) request()->query('service', 'csf-curp-clon');

        $this->service = Service::query()
            ->whereIn('code', ['csf-curp-clon', 'localizar-nss'])
            ->where('code', $serviceCode)
            ->firstOrFail();

        if (! $this->service->isAvailable()) {
            Notification::make()
                ->title('Servicio no disponible')
                ->body($this->service->unavailableReason())
                ->warning()
                ->send();
        }

        $this->purchaseQuote = $this->quoteFor($this->service, auth()->user());
        $this->form->fill([
            'requests' => [[]],
        ]);
    }

    public function getTitle(): string
    {
        return ($this->service->code ?? '') === 'localizar-nss'
            ? 'Localizar NSS (Lote)'
            : 'Constancias de Situación Fiscal (Lote)';
    }

    public function form(Form $form): Form
    {
        $isNssLookup = ($this->service->code ?? '') === 'localizar-nss';

        return $form
            ->schema([
                Section::make('Solicitudes')
                    ->description($isNssLookup
                        ? 'Agrega una CURP por solicitud. El NSS lo devuelve el servicio al procesar cada orden.'
                        : 'Agrega una solicitud por cada constancia que necesitas.')
                    ->schema([
                        Repeater::make('requests')
                            ->label('Solicitudes')
                            ->schema($isNssLookup
                                ? [
                                    TextInput::make('curp')
                                        ->label('CURP')
                                        ->required()
                                        ->regex('/^[A-Z]{4}\d{6}[HM][A-Z]{2}[A-Z]{3}[A-Z0-9]{2}$/')
                                        ->validationMessages([
                                            'regex' => 'Ingresa una CURP válida de 18 caracteres en mayúsculas.',
                                        ]),
                                ]
                                : [
                                    TextInput::make('curp')
                                        ->label('CURP o RFC')
                                        ->required()
                                        ->regex('/^[A-Z]{4}\d{6}[HM][A-Z]{2}[A-Z]{3}[A-Z0-9]{2}$/')
                                        ->validationMessages([
                                            'regex' => 'Ingresa una CURP válida de 18 caracteres en mayúsculas.',
                                        ]),
                                    TextInput::make('lugarEmision')
                                        ->label('Lugar de emisión')
                                        ->placeholder('Ej. Cuauhtémoc, Ciudad de México')
                                        ->required()
                                        ->validationMessages([
                                            'required' => 'Indica el lugar de emisión.',
                                        ]),
                                ])
                            ->columns(['default' => 1, '2xl' => 2])
                            ->defaultItems(1)
                            ->minItems(1)
                            ->addActionLabel('Agregar solicitud')
                            ->reorderable(false)
                            ->live(),
                    ]),
            ])
            ->statePath('data');
    }

    private function quoteFor(Service $service, User $user): array
    {
        return ['service_id' => $service->id] + app(\App\Services\PricingService::class)->quote($service, $user);
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        $this->quotedQuantity = count($this->data['requests'] ?? []);

        return parent::render();
    }

    public function submit()
    {
        $this->service->refresh();

        if (! $this->service->isAvailable()) {
            Notification::make()
                ->title('Servicio no disponible')
                ->body($this->service->unavailableReason())
                ->warning()
                ->send();

            return redirect()->to(OrderResource::getUrl('index', panel: 'dashboard'));
        }

        $rawState = $this->form->getRawState();
        $rawRows = $rawState['requests'] ?? [];
        $hasLugarEmision = collect($this->service->form_schema ?? [])
            ->contains(fn (array $field): bool => ($field['name'] ?? '') === 'lugarEmision');

        if ($hasLugarEmision) {
            foreach ($rawRows as $key => $row) {
                if (blank($row['lugarEmision'] ?? null)) {
                    throw ValidationException::withMessages([
                        "data.requests.{$key}.lugarEmision" => 'Indica el lugar de emisión.',
                    ]);
                }
            }
        }

        $state = $this->form->getState();
        $rows = $state['requests'] ?? [];

        if (($this->service->code ?? '') === 'localizar-nss') {
            $rows = collect($rows)
                ->map(fn (array $row): array => [
                    'curp' => strtoupper(trim((string) ($row['curp'] ?? ''))),
                ])
                ->all();
        }

        $authenticatedUser = auth()->user();

        $updatedQuote = DB::transaction(function () use ($authenticatedUser, $rows): ?array {
            $service = Service::query()->lockForUpdate()->findOrFail($this->service->id);

            if (! $service->isAvailable()) {
                throw ValidationException::withMessages([
                    'data.requests' => $service->unavailableReason(),
                ]);
            }

            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($authenticatedUser->id);

            $quote = $this->quoteFor($service, $user);
            if ($this->purchaseQuote != $quote || $this->quotedQuantity !== count($rows)) {
                return $quote;
            }
            $totalCost = round($quote['price'] * count($rows), 2);
            $snapshot = [
                'price_at_purchase' => $quote['price'],
                'pricing_tier_id' => $quote['pricing_tier_id'],
                'service_price_snapshot' => $service->price,
                'service_cost_snapshot' => $service->cost ?? 0,
            ];

            if ($totalCost > (float) $user->balance) {
                throw ValidationException::withMessages([
                    'data.requests' => 'Fondos insuficientes para enviar este lote.',
                ]);
            }

            $user->subtractBalance($totalCost, 'Pago de servicios por lote');

            $jobs = collect($rows)
                ->map(function (array $row) use ($user, $service, $snapshot): ProcessBatchOrderJob {
                    $settlementId = (string) Str::uuid();
                    DB::table('batch_order_settlements')->insert([
                        'id' => $settlementId,
                        'user_id' => $user->id,
                        'service_id' => $service->id,
                        'amount' => $snapshot['price_at_purchase'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    return new ProcessBatchOrderJob($user, $service, $row, $snapshot, $settlementId);
                })
                ->all();

            Bus::batch($jobs)->allowFailures()->dispatch();

            return null;
        });

        if ($updatedQuote !== null) {
            $this->purchaseQuote = $updatedQuote;
            $this->quotedQuantity = count($rows);
            $this->quoteChanged = true;
            $this->addError('data.requests', 'El importe cambió. Revisa el precio actualizado y confirma nuevamente.');

            return;
        }

        Notification::make()
            ->success()
            ->title('Lote enviado a proceso')
            ->send();

        return redirect()->to(OrderResource::getUrl('index', panel: 'dashboard'));
    }
}