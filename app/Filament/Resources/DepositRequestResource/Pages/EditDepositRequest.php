<?php

namespace App\Filament\Resources\DepositRequestResource\Pages;

use App\Filament\Resources\DepositRequestResource;
use App\Models\DepositRequest;
use App\Services\RechargePromotionService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditDepositRequest extends EditRecord
{
    protected static string $resource = DepositRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->visible(fn (DepositRequest $record): bool => auth()->user()->is_admin
                    && in_array($record->status, ['pending', 'rejected'], true))
                ->using(function (DepositRequest $record): bool {
                    if (app(RechargePromotionService::class)->deleteUnapproved($record)) {
                        return true;
                    }

                    Notification::make()->title('Esta solicitud ya fue procesada o eliminada.')->warning()->send();

                    return false;
                }),
        ];
    }
}
