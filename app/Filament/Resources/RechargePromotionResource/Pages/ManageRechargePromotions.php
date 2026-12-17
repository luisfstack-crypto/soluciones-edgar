<?php

namespace App\Filament\Resources\RechargePromotionResource\Pages;

use App\Filament\Resources\RechargePromotionResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageRechargePromotions extends ManageRecords
{
    protected static string $resource = RechargePromotionResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
