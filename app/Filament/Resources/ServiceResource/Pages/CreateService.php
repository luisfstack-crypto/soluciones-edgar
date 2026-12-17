<?php

namespace App\Filament\Resources\ServiceResource\Pages;

use App\Filament\Resources\ServiceResource;
use App\Services\PricingService;
use Filament\Resources\Pages\CreateRecord;

class CreateService extends CreateRecord
{
    protected static string $resource = ServiceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        app(PricingService::class)->requireConfirmation(
            ServiceResource::losses($data['name'], (float) $data['price'], (float) $data['cost'], []),
            (bool) ($data['confirm_losses'] ?? false), 'data.confirm_losses'
        );

        unset($data['confirm_losses']);

        return $data;
    }
}
