<?php

namespace App\Filament\Resources\PricingTierResource\Pages;

use App\Filament\Resources\PricingTierResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManagePricingTiers extends ManageRecords
{
    protected static ?string $title = 'Niveles de tarifa';

    protected static string $resource = PricingTierResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->mutateFormDataUsing(fn (array $data) => PricingTierResource::validateBaseDiscount($data))];
    }
}
