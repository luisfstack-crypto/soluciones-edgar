<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RechargePromotionResource\Pages;
use App\Models\RechargePromotion;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RechargePromotionResource extends Resource
{
    protected static ?string $model = RechargePromotion::class;
    protected static ?string $navigationGroup = 'Precios y promociones';
    protected static ?string $navigationIcon = 'heroicon-o-gift';
    protected static ?string $navigationLabel = 'Promociones de recarga';
    protected static ?string $modelLabel = 'Promoción de recarga';
    protected static ?string $pluralModelLabel = 'Promociones de recarga';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Nombre')->required()->maxLength(255),
            Forms\Components\Select::make('bonus_type')->label('Tipo de bono')
                ->options(['percentage' => 'Porcentaje', 'fixed' => 'Monto fijo'])->required(),
            Forms\Components\TextInput::make('bonus_value')->label('Valor del bono')
                ->numeric()->minValue(0.01)->maxValue(99999999.99)->step(0.01)->required(),
            Forms\Components\TextInput::make('min_amount')->label('Recarga mínima')->prefix('$')
                ->numeric()->minValue(0)->maxValue(99999999.99)->step(0.01)->required(),
            Forms\Components\Select::make('pricing_tier_id')->label('Nivel de tarifa')
                ->relationship('pricingTier', 'name')->placeholder('Todos los niveles')->searchable()->preload(),
            Forms\Components\DateTimePicker::make('starts_at')->label('Inicio (Ciudad de México)')
                ->timezone('America/Mexico_City')->required(),
            Forms\Components\DateTimePicker::make('ends_at')->label('Fin (Ciudad de México)')
                ->timezone('America/Mexico_City')->afterOrEqual('starts_at')->required(),
            Forms\Components\TextInput::make('max_uses_per_user')->label('Usos máximos por usuario')
                ->integer()->minValue(1)->maxValue(2147483647)->placeholder('Sin límite'),
            Forms\Components\Toggle::make('is_active')->label('Activa')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('starts_at', 'desc')->columns([
            Tables\Columns\TextColumn::make('name')->extraCellAttributes(['data-se-label' => 'Nombre'])->wrap()->label('Nombre')->searchable(),
            Tables\Columns\TextColumn::make('bonus_value')->extraCellAttributes(['data-se-label' => 'Bono'])->wrap()->label('Bono')
                ->formatStateUsing(fn (RechargePromotion $record) => $record->bonusLabel()),
            Tables\Columns\TextColumn::make('min_amount')->extraCellAttributes(['data-se-label' => 'Recarga mínima'])->wrap()->label('Recarga mínima')->money('MXN', locale: 'es_MX')
                    ->fontFamily(\Filament\Support\Enums\FontFamily::Mono)
                    ->alignEnd(),
            Tables\Columns\TextColumn::make('pricingTier.name')->extraCellAttributes(['data-se-label' => 'Nivel de tarifa'])->wrap()->label('Nivel de tarifa')->placeholder('Todos los niveles'),
            Tables\Columns\TextColumn::make('starts_at')->extraCellAttributes(['data-se-label' => 'Inicio (CDMX)'])->wrap()->label('Inicio (CDMX)')->dateTime(timezone: 'America/Mexico_City')->sortable(),
            Tables\Columns\TextColumn::make('ends_at')->extraCellAttributes(['data-se-label' => 'Fin (CDMX)'])->wrap()->label('Fin (CDMX)')->dateTime(timezone: 'America/Mexico_City')->sortable(),
            Tables\Columns\TextColumn::make('max_uses_per_user')->extraCellAttributes(['data-se-label' => 'Usos por usuario'])->wrap()->label('Usos por usuario')->numeric(decimalPlaces: 0, locale: 'es_MX')->alignEnd()->placeholder('Sin límite'),
            Tables\Columns\TextColumn::make('is_active')->extraCellAttributes(['data-se-label' => 'Estado'])->wrap()->label('Estado')
                ->formatStateUsing(fn (bool $state): string => $state ? 'Activa' : 'Inactiva')
                ->badge()
                ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                ->icon(fn (bool $state): string => $state ? 'heroicon-m-check-circle' : 'heroicon-m-pause-circle'),
        ])->actions([
            Tables\Actions\ActionGroup::make([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('deactivate')
                    ->label('Desactivar')
                    ->color('warning')
                    ->icon('heroicon-o-pause-circle')
                    ->visible(fn (RechargePromotion $record): bool => $record->is_active)
                    ->authorize(fn (RechargePromotion $record): bool => static::canEdit($record))
                    ->requiresConfirmation()
                    ->modalHeading('Desactivar promoción')
                    ->modalDescription('Esta promoción dejará de estar disponible para nuevas recargas.')
                    ->action(fn (RechargePromotion $record) => $record->update(['is_active' => false])),
                Tables\Actions\Action::make('activate')
                    ->label('Activar')
                    ->color('success')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn (RechargePromotion $record): bool => ! $record->is_active)
                    ->authorize(fn (RechargePromotion $record): bool => static::canEdit($record))
                    ->requiresConfirmation()
                    ->modalHeading('Activar promoción')
                    ->modalDescription('La promoción estará disponible cuando se cumplan sus condiciones.')
                    ->action(fn (RechargePromotion $record) => $record->update(['is_active' => true])),
                Tables\Actions\DeleteAction::make(),
            ])->label('Acciones')->tooltip('Acciones')->iconButton(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRechargePromotions::route('/')];
    }
}
