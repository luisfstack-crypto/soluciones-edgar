<?php

namespace App\Filament\Resources\PricingTierResource\Pages;

use App\Filament\Resources\PricingTierResource;
use App\Models\PricingTier;
use App\Models\Service;
use App\Models\User;
use App\Services\PricingService;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Locked;

class PreviewTierPrices extends Page
{
    protected static string $resource = PricingTierResource::class;
    protected static string $view = 'filament.resources.pricing-tier-resource.pages.preview-tier-prices';
    protected static ?string $title = 'Vista previa como cliente';

    #[Locked]
    public int $tierId;

    public function mount(int $record): void
    {
        abort_unless(auth()->user()?->is_admin, 403);
        $this->tierId = PricingTier::where('is_active', true)->findOrFail($record)->id;
    }

    protected function getViewData(): array
    {
        abort_unless(auth()->user()?->is_admin, 403);
        $tier = PricingTier::where('is_active', true)->findOrFail($this->tierId);
        $previewUser = new User(['pricing_tier_id' => $tier->id]);
        $previewUser->setRelation('pricingTier', $tier);
        $pricing = app(PricingService::class);

        return [
            'services' => Service::orderBy('name')->get()->map(fn (Service $service) => [
                'name' => $service->name,
                'suggested_price' => $service->suggested_price,
                'quote' => $pricing->quote($service, $previewUser),
            ]),
        ];
    }
}
