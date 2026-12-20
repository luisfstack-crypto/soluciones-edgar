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
        foreach (\App\Models\PricingTier::orderBy('sort_order')->get() as $tier) {
            $path = "tier_prices.{$tier->id}";
            $fields[] = \Filament\Forms\Components\Select::make("{$path}.mode")
                ->label($tier->name)->options(\App\Services\PricingService::MODES)
                ->default('inherit')->required()->live()
                ->afterStateUpdated(fn (\Filament\Forms\Set $set) => $set('confirm_losses', false));
            $fields[] = TextInput::make("{$path}.value")
                ->label('Valor')->numeric()->minValue(0)->step(0.01)->rule('decimal:0,2')
                ->visible(fn (\Filament\Forms\Get $get) => $get("{$path}.mode") !== 'inherit')
                ->required(fn (\Filament\Forms\Get $get) => $get("{$path}.mode") !== 'inherit')
                ->live(onBlur: true)
                ->afterStateUpdated(fn (\Filament\Forms\Set $set) => $set('confirm_losses', false));
            $fields[] = \Filament\Forms\Components\Placeholder::make("margin_{$tier->id}")
                ->label('Precio final / margen')
                ->content(function (\Filament\Forms\Get $get) use ($tier, $path) {
                    $service = new Service(['price' => $get('price') ?: 0, 'cost' => $get('cost')]);
                    $pricing = app(\App\Services\PricingService::class);
                    $quote = $pricing->calculate($service, $tier, $get("{$path}.mode") ?? 'inherit', is_numeric($get("{$path}.value")) ? (float) $get("{$path}.value") : null);
                    $margin = $pricing->margin($quote['final_price'], $service->docmxCost());

                    return '$'.number_format($quote['final_price'], 2).' / '.($margin === null ? 'Costo sin definir' : '$'.number_format($margin, 2));
                });
        }
        return $fields;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['tier_prices'] = [];
        foreach ($this->record->tierPrices()->get() as $override) {
            $data['tier_prices'][$override->pricing_tier_id] = [
                'mode' => $override->override_type ?? 'fixed_price',
                'value' => $override->override_value ?? $override->price,
            ];
        }
        $data['confirm_losses'] = false;
        return $data;
    }

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($record, $data) {
            $service = Service::query()->lockForUpdate()->findOrFail($record->id);
            $prices = $data['tier_prices'] ?? [];
            app(\App\Services\PricingService::class)->requireConfirmation(
                ServiceResource::losses($data['name'], (float) $data['price'], (float) $data['cost'], $prices),
                (bool) ($data['confirm_losses'] ?? false), 'data.confirm_losses'
            );
            unset($data['tier_prices'], $data['confirm_losses']);
            $service->update($data);
            $pricing = app(\App\Services\PricingService::class);
            foreach (\App\Models\PricingTier::all() as $tier) {
                $entry = $prices[$tier->id] ?? ['mode' => 'inherit'];
                $mode = $entry['mode'] ?? 'inherit';
                $value = $entry['value'] ?? null;
                $existing = $service->tierPrices()->where('pricing_tier_id', $tier->id)->first();
                $unchanged = $existing && $mode === ($existing->override_type ?? 'fixed_price')
                    && (float) $value === (float) ($existing->override_value ?? $existing->price);
                if (! $unchanged) {
                    $pricing->validateOverride($service, $mode, $value, "data.tier_prices.{$tier->id}.value");
                }
                $pricing->saveOverride($service, $tier, $mode, $mode === 'inherit' ? null : (float) $value);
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
