<?php

namespace App\Filament\Resources\ServiceResource\Pages;

use App\Filament\Resources\ServiceResource;
use App\Models\Service;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditService extends EditRecord
{
    protected static string $resource = ServiceResource::class;

    public static function tierPriceFields(): array
    {
        $fields = [];
        foreach (\App\Models\PricingTier::where('is_default', false)->orderBy('sort_order')->get() as $tier) {
            $fields[] = TextInput::make("tier_prices.{$tier->id}")
                ->label($tier->name)
                ->numeric()->minValue(0)->maxValue(99999999.99)->step(0.01)->rule('decimal:0,2')
                ->placeholder('Precio público')
                ->live(onBlur: true)
                ->afterStateUpdated(fn (\Filament\Forms\Set $set) => $set('confirm_losses', false));
            $fields[] = \Filament\Forms\Components\Placeholder::make("margin_{$tier->id}")
                ->label('Ganancia / pérdida')
                ->content(function (\Filament\Forms\Get $get) use ($tier) {
                    $price = $get("tier_prices.{$tier->id}") ?? $get('price');
                    $cost = (float) $get('cost') ?: null;
                    $margin = app(\App\Services\PricingService::class)->margin((float) $price, $cost);

                    return new \Illuminate\Support\HtmlString($margin === null
                        ? '<span class="text-warning-600">Costo sin definir</span>'
                        : '<span class="'.($margin < 0 ? 'text-danger-600' : '').'">$'.number_format($margin, 2).'</span>');
                });
        }
        $fields[] = \Filament\Forms\Components\Placeholder::make('loss_summary')
            ->label('Precios por debajo del costo')
            ->content(function (\Filament\Forms\Get $get) {
                $losses = self::losses($get('name') ?? 'Servicio', (float) $get('price'), (float) $get('cost'), $get('tier_prices') ?? []);
                return new \Illuminate\Support\HtmlString('<ul class="list-disc pl-5 text-danger-600">'.implode('', array_map(
                    fn (string $loss) => '<li>'.e($loss).'</li>', $losses
                )).'</ul>');
            })
            ->visible(fn (\Filament\Forms\Get $get) => self::losses($get('name') ?? 'Servicio', (float) $get('price'), (float) $get('cost'), $get('tier_prices') ?? []) !== []);
        $fields[] = \Filament\Forms\Components\Checkbox::make('confirm_losses')
            ->label('Confirmo que deseo guardar todos los precios con pérdida indicados.')
            ->visible(fn (\Filament\Forms\Get $get) => self::losses($get('name') ?? 'Servicio', (float) $get('price'), (float) $get('cost'), $get('tier_prices') ?? []) !== [])
            ->default(false);
        return $fields;
    }

    private static function losses(string $name, float $public, float $cost, array $prices): array
    {
        if ($cost === 0.0) {
            return [];
        }
        $pricing = app(\App\Services\PricingService::class);
        $losses = [];
        if ($public < $cost) {
            $losses[] = $pricing->lossDescription($name.' (Público)', $public, $cost);
        }
        foreach (\App\Models\PricingTier::where('is_default', false)->get() as $tier) {
            $price = $prices[$tier->id] ?? $public;
            if ($price === '') {
                $price = $public;
            }
            if ((float) $price < $cost) {
                $losses[] = $pricing->lossDescription($name.' ('.$tier->name.')', (float) $price, $cost);
            }
        }

        return $losses;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['tier_prices'] = $this->record->tierPrices()->pluck('price', 'pricing_tier_id')->all();
        $data['confirm_losses'] = false;
        return $data;
    }

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($record, $data) {
            $service = Service::query()->lockForUpdate()->findOrFail($record->id);
            $prices = $data['tier_prices'] ?? [];
            app(\App\Services\PricingService::class)->requireConfirmation(
                self::losses($data['name'], (float) $data['price'], (float) $data['cost'], $prices),
                (bool) ($data['confirm_losses'] ?? false), 'data.confirm_losses'
            );
            unset($data['tier_prices'], $data['confirm_losses']);
            $service->update($data);
            foreach (\App\Models\PricingTier::where('is_default', false)->get() as $tier) {
                $price = $prices[$tier->id] ?? null;
                if ($price === null || $price === '') {
                    $service->tierPrices()->where('pricing_tier_id', $tier->id)->delete();
                } else {
                    $service->tierPrices()->updateOrCreate(['pricing_tier_id' => $tier->id], ['price' => $price]);
                }
            }
            return $service;
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('toggleMaintenance')
                ->label(fn (): string => $this->record->is_maintenance ? 'Reactivar servicio' : 'Poner en mantenimiento')
                ->color(fn (): string => $this->record->is_maintenance ? 'success' : 'warning')
                ->icon(fn (): string => $this->record->is_maintenance ? 'heroicon-o-check-circle' : 'heroicon-o-wrench-screwdriver')
                ->requiresConfirmation()
                ->modalHeading(fn (): string => $this->record->is_maintenance ? 'Reactivar servicio' : 'Poner en mantenimiento')
                ->modalDescription(fn (): string => $this->record->is_maintenance
                    ? 'Los clientes podrán solicitar este servicio si está dentro de su horario.'
                    : 'Los clientes no podrán solicitar este servicio mientras esté en mantenimiento.')
                ->form(fn (): array => $this->record->is_maintenance ? [] : [
                    TextInput::make('maintenance_message')
                        ->label('Mensaje de mantenimiento (opcional)')
                        ->placeholder('Ej. Volvemos mañana a las 9:00')
                        ->maxLength(255),
                ])
                ->action(function (array $data): void {
                    /** @var Service $service */
                    $service = $this->record;
                    $wasInMaintenance = $service->is_maintenance;
                    $service->is_maintenance = ! $wasInMaintenance;
                    $service->maintenance_message = $service->is_maintenance
                        ? ($data['maintenance_message'] ?? $service->maintenance_message)
                        : null;
                    $service->save();

                    Notification::make()
                        ->title($service->is_maintenance ? 'Servicio en mantenimiento' : 'Servicio reactivado')
                        ->success()
                        ->send();
                }),
            Actions\DeleteAction::make(),
        ];
    }
}
