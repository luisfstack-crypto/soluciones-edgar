<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PricingTierResource\Pages;
use App\Models\PricingTier;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PricingTierResource extends Resource
{
    protected static ?string $model = PricingTier::class;
    protected static ?string $navigationGroup = 'Precios y promociones';
    protected static ?string $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationLabel = 'Niveles de tarifa';
    protected static ?string $breadcrumb = 'Niveles de tarifa';
    protected static ?string $modelLabel = 'Nivel de tarifa';
    protected static ?string $pluralModelLabel = 'Niveles de tarifa';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Nombre')->required()->maxLength(255)->unique(ignoreRecord: true),
            Forms\Components\Textarea::make('description')->label('Descripción'),
            Forms\Components\TextInput::make('base_discount_pct')->label('Descuento base (%)')
                ->numeric()->minValue(0)->maxValue(100)->step(0.01)->rule('decimal:0,2')->required()->default(0)->live(onBlur: true)
                ->afterStateUpdated(fn (Forms\Set $set) => $set('confirm_losses', false)),
            Forms\Components\Checkbox::make('confirm_losses')->label('Confirmo el descuento base aunque algunos precios heredados queden por debajo del costo.')
                ->visible(fn (Forms\Get $get, ?PricingTier $record) => self::baseDiscountLosses($record, (float) $get('base_discount_pct')) !== [])
                ->default(false),
            Forms\Components\Toggle::make('is_active')->label('Activo')->default(true)
                ->disabled(fn (?PricingTier $record) => $record?->is_default),
            Forms\Components\TextInput::make('sort_order')->label('Orden')->integer()->default(0)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->withCount(['prices' => fn ($prices) => $prices->whereHas('service')]))->defaultSort('sort_order')->columns([
            Tables\Columns\TextColumn::make('name')->extraCellAttributes(['data-se-label' => 'Nombre'])->wrap()->label('Nombre')->searchable(),
            Tables\Columns\TextColumn::make('base_discount_pct')->extraCellAttributes(['data-se-label' => 'Descuento base'])->wrap()->label('Descuento base')->numeric(maxDecimalPlaces: 2, locale: 'es_MX')->suffix('%')->alignEnd(),
            Tables\Columns\TextColumn::make('prices_count')->label('Con excepción'),
            Tables\Columns\TextColumn::make('inherited_count')->label('Heredados')->getStateUsing(fn (PricingTier $record) => \App\Models\Service::count() - $record->prices_count),
            Tables\Columns\IconColumn::make('is_default')->extraCellAttributes(['data-se-label' => 'Predeterminado'])->label('Predeterminado')->boolean(),
            Tables\Columns\IconColumn::make('is_active')->extraCellAttributes(['data-se-label' => 'Activo'])->label('Activo')->boolean(),
        ])->actions([
            Tables\Actions\Action::make('prices')->label('Precios')->icon('heroicon-o-table-cells')
                ->url(fn (PricingTier $record) => static::getUrl('prices', ['record' => $record])),
            Tables\Actions\EditAction::make()->label('Editar')
                ->mutateFormDataUsing(fn (array $data, PricingTier $record) => self::validateBaseDiscount($data, $record)),
            Tables\Actions\ActionGroup::make([
                Tables\Actions\Action::make('preview')->label('Vista previa')->icon('heroicon-o-eye')
                    ->visible(fn (PricingTier $record) => $record->is_active && auth()->user()?->is_admin)
                    ->url(fn (PricingTier $record) => static::getUrl('preview', ['record' => $record])),
            ])->label('Acciones')->tooltip('Acciones')->iconButton(),
        ]);
    }

    public static function baseDiscountLosses(?PricingTier $record, float $discount): array
    {
        if ($record && (float) $record->base_discount_pct === $discount) {
            return [];
        }
        $tier = new PricingTier(['base_discount_pct' => $discount]);
        $pricing = app(\App\Services\PricingService::class);
        $services = \App\Models\Service::query()
            ->when($record, fn ($query) => $query->whereDoesntHave('tierPrices', fn ($prices) => $prices->where('pricing_tier_id', $record->id)))
            ->get();
        $losses = [];
        foreach ($services as $service) {
            $price = $pricing->calculate($service, $tier, 'inherit', null)['final_price'];
            if ($pricing->warning($price, $service->docmxCost()) === 'danger') {
                $losses[] = $pricing->lossDescription($service->name, $price, $service->docmxCost());
            }
        }

        return $losses;
    }

    public static function validateBaseDiscount(array $data, ?PricingTier $record = null): array
    {
        app(\App\Services\PricingService::class)->requireConfirmation(
            self::baseDiscountLosses($record, (float) $data['base_discount_pct']),
            (bool) ($data['confirm_losses'] ?? false), 'confirm_losses',
        );
        unset($data['confirm_losses']);

        return $data;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePricingTiers::route('/'),
            'prices' => Pages\EditTierPrices::route('/{record}/prices'),
            'preview' => Pages\PreviewTierPrices::route('/{record}/preview'),
        ];
    }
}
