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
    public bool $confirmed = false;

    #[Locked]
    public ?string $confirmationSignature = null;

    public function mount(int $record): void
    {
        $tier = PricingTier::findOrFail($record);
        abort_if($tier->is_default, 403);
        $this->tierId = $tier->id;
        $this->prices = $tier->prices()->pluck('price', 'service_id')->all();
    }

    public function updatedPrices(): void
    {
        $this->confirmed = false;
        $this->confirmationSignature = null;
    }

    public function updatedConfirmed(bool $confirmed): void
    {
        $this->confirmationSignature = $confirmed
            ? hash('sha256', json_encode($this->losses(Service::orderBy('id')->get())))
            : null;
    }

    private function losses($services): array
    {
        $pricing = app(PricingService::class);
        $losses = [];
        foreach ($services as $service) {
            $price = $this->prices[$service->id] ?? null;
            $price = is_numeric($price) ? (float) $price : (float) $service->price;
            if ($pricing->warning($price, $service->docmxCost()) === 'danger') {
                $losses[] = $pricing->lossDescription($service->name, $price, $service->docmxCost());
            }
        }

        return $losses;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('prefill')->label('Prellenar precios')->requiresConfirmation()
                ->modalDescription('Se completarán los precios faltantes con el descuento base, redondeados a pesos enteros.')
                ->form([
                    Toggle::make('overwrite_existing')->label('Sobrescribir precios ya configurados')->default(false),
                ])
                ->action(function (array $data): void {
                    $tier = PricingTier::findOrFail($this->tierId);
                    $pricing = app(PricingService::class);
                    $savedPrices = $tier->prices()->pluck('price', 'service_id')->all();
                    foreach (Service::all() as $service) {
                        if (! ($data['overwrite_existing'] ?? false)) {
                            $current = $this->prices[$service->id] ?? null;
                            if (filled($current)) {
                                continue;
                            }
                            if (isset($savedPrices[$service->id])) {
                                $this->prices[$service->id] = $savedPrices[$service->id];
                                continue;
                            }
                        }
                        $this->prices[$service->id] = $pricing->prefill($service->price, $tier->base_discount_pct);
                    }
                    $this->updatedPrices();
                }),
        ];
    }

    public function save(): void
    {
        $this->validate(['prices.*' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2']);
        DB::transaction(function (): void {
            $tier = PricingTier::query()->lockForUpdate()->findOrFail($this->tierId);
            abort_if($tier->is_default, 403);
            $pricing = app(PricingService::class);
            $services = Service::query()->orderBy('id')->lockForUpdate()->get();
            $losses = $this->losses($services);
            $confirmed = $this->confirmed && $this->confirmationSignature === hash('sha256', json_encode($losses));
            $pricing->requireConfirmation($losses, $confirmed, 'confirmed');

            foreach ($services as $service) {
                $price = $this->prices[$service->id] ?? null;
                if ($price === null || $price === '') {
                    $tier->prices()->where('service_id', $service->id)->delete();
                } else {
                    $tier->prices()->updateOrCreate(['service_id' => $service->id], ['price' => $price]);
                }
            }
        });
        $this->confirmed = false;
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
