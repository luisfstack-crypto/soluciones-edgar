<?php

namespace App\Filament\Resources\PricingTierResource\Pages;

use App\Filament\Resources\PricingTierResource;
use App\Models\PricingTier;
use App\Models\Service;
use App\Services\PricingService;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;

class EditTierPrices extends Page
{
    protected static string $resource = PricingTierResource::class;
    protected static string $view = 'filament.resources.pricing-tier-resource.pages.edit-tier-prices';
    protected static ?string $title = 'Matriz de precios';

    #[Locked]
    public int $tierId;

    public array $prices = [];
    public array $modes = [];
    public array $selected = [];
    public string $filter = 'all';

    #[Locked]
    public array $originalOverrides = [];
    public bool $confirmed = false;

    #[Locked]
    public ?string $confirmationSignature = null;

    public function mount(int $record): void
    {
        $tier = PricingTier::findOrFail($record);
        $this->tierId = $tier->id;
        $this->modes = Service::pluck('id')->mapWithKeys(fn ($id) => [$id => 'inherit'])->all();
        foreach ($tier->prices()->whereNotNull('service_id')->get() as $override) {
            $this->originalOverrides[$override->service_id] = [
                'mode' => $override->override_type ?? 'fixed_price',
                'value' => (float) ($override->override_value ?? $override->price),
            ];
            $this->modes[$override->service_id] = $override->override_type ?? 'fixed_price';
            $this->prices[$override->service_id] = $override->override_value ?? $override->price;
        }
    }

    public function updatedPrices(): void
    {
        $this->confirmed = false;
        $this->confirmationSignature = null;
    }

    public function updatedModes($mode, $id): void
    {
        if ($mode === 'inherit') {
            unset($this->prices[$id]);
        }
        $this->updatedPrices();
    }

    public function modeFor(int $id): string
    {
        return $this->modes[$id] ?? (isset($this->prices[$id]) ? 'fixed_price' : 'inherit');
    }

    public function updatedConfirmed(bool $confirmed): void
    {
        $this->confirmationSignature = $confirmed
            ? hash('sha256', json_encode($this->losses(Service::orderBy('id')->get())))
            : null;
    }

    private function losses($services, ?PricingTier $tier = null): array
    {
        $pricing = app(PricingService::class);
        $tier ??= PricingTier::findOrFail($this->tierId);
        $losses = [];
        foreach ($services as $service) {
            $price = $this->preview($service, $tier)['final_price'];
            if ($pricing->warning($price, $service->docmxCost()) === 'danger') {
                $losses[] = $pricing->lossDescription($service->name, $price, $service->docmxCost());
            }
        }

        return $losses;
    }

    public function preview(Service $service, PricingTier $tier, float $bonus = 0): array
    {
        $value = $this->prices[$service->id] ?? null;
        return app(PricingService::class)->calculate($service, $tier, $this->modeFor($service->id), is_numeric($value) ? (float) $value : null, $bonus);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetSelected')->label('Heredar seleccionados')->requiresConfirmation()
                ->modalDescription('Los servicios seleccionados heredarán el descuento base al guardar.')
                ->action(function (): void {
                    foreach ($this->selected as $id) {
                        $this->modes[$id] = 'inherit';
                        unset($this->prices[$id]);
                    }
                    $this->selected = [];
                    $this->updatedPrices();
                }),
            Action::make('prefill')->label('Prellenar precios')->requiresConfirmation()
                ->modalDescription('Se completarán los precios faltantes con el descuento base, redondeados a pesos enteros.')
                ->form([
                    Toggle::make('overwrite_existing')->label('Sobrescribir precios ya configurados')->default(false),
                ])
                ->action(function (array $data): void {
                    $tier = PricingTier::findOrFail($this->tierId);
                    $pricing = app(PricingService::class);
                    foreach (Service::all() as $service) {
                        if (! ($data['overwrite_existing'] ?? false) && $this->modeFor($service->id) !== 'inherit') {
                            continue;
                        }
                        $this->modes[$service->id] = 'fixed_price';
                        $this->prices[$service->id] = $pricing->prefill($service->price, $tier->base_discount_pct);
                    }
                    $this->updatedPrices();
                }),
        ];
    }

    public function save(): void
    {
        DB::transaction(function (): void {
            $tier = PricingTier::query()->lockForUpdate()->findOrFail($this->tierId);
            $pricing = app(PricingService::class);
            $services = Service::query()->orderBy('id')->lockForUpdate()->get();
            foreach ($services as $service) {
                $mode = $this->modeFor($service->id);
                $value = $this->prices[$service->id] ?? null;
                $original = $this->originalOverrides[$service->id] ?? null;
                if ($original && $mode === $original['mode'] && is_numeric($value) && (float) $value === (float) $original['value']) {
                    continue;
                }
                $pricing->validateOverride($service, $mode, $value, 'prices.'.$service->id);
            }
            $losses = $this->losses($services, $tier);
            $confirmed = $this->confirmed && $this->confirmationSignature === hash('sha256', json_encode($losses));
            $pricing->requireConfirmation($losses, $confirmed, 'confirmed');

            foreach ($services as $service) {
                if (! array_key_exists($service->id, $this->modes) && ! array_key_exists($service->id, $this->prices)) {
                    continue;
                }
                $mode = $this->modeFor($service->id);
                if ($mode === 'inherit' && ! array_key_exists($service->id, $this->originalOverrides)) {
                    continue;
                }
                $value = $this->prices[$service->id] ?? null;
                $pricing->saveOverride($service, $tier, $mode, $mode === 'inherit' ? null : (float) $value);
            }
        });
        $this->originalOverrides = [];
        foreach (PricingTier::findOrFail($this->tierId)->prices()->whereNotNull('service_id')->get() as $override) {
            $this->originalOverrides[$override->service_id] = [
                'mode' => $override->override_type ?? 'fixed_price',
                'value' => (float) ($override->override_value ?? $override->price),
            ];
        }
        $this->updatedPrices();
        Notification::make()->title('Precios guardados')->success()->send();
    }

    protected function getViewData(): array
    {
        return [
            'tier' => PricingTier::findOrFail($this->tierId),
            'services' => Service::orderBy('name')->get(),
            'pricing' => app(PricingService::class),
        ];
    }
}
