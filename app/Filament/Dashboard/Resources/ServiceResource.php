<?php

namespace App\Filament\Dashboard\Resources;

use App\Filament\Dashboard\Resources\ServiceResource\Pages;
use App\Models\Service;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static ?string $navigationIcon = 'heroicon-o-bolt';
    protected static ?string $navigationLabel = 'Catálogo de Servicios';
    protected static ?string $modelLabel = 'Servicio';
    protected static ?string $pluralModelLabel = 'Servicios';
    protected static ?string $navigationGroup = 'Operaciones';
    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('suggested_price')
                ->label('Venta al público')
                ->numeric()
                ->prefix('$')
                ->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->contentGrid([
                'md' => 2,
                'xl' => 3,
            ])
            ->columns([
                Tables\Columns\Layout\Stack::make([
                    Tables\Columns\Layout\Stack::make([
                        Tables\Columns\TextColumn::make('is_maintenance')
                            ->label('')
                            ->formatStateUsing(fn (bool $state): ?string => $state ? 'En mantenimiento' : null)
                            ->description(fn (?Service $record): ?string => $record?->is_maintenance ? $record->unavailableReason() : null)
                            ->badge()
                            ->color('warning')
                            ->visible(fn (?Service $record): bool => $record === null || $record->is_maintenance),
                        Tables\Columns\TextColumn::make('name')
                            ->weight('bold')
                            ->size(Tables\Columns\TextColumn\TextColumnSize::Large)
                            ->color('primary')
                            ->searchable(),
                            
                        ViewColumn::make('price')
                            ->getStateUsing(fn (Service $record) => app(\App\Services\PricingService::class)->quote($record, auth()->user())['price'])
                            ->view('filament.columns.price-reveal'),

                        Tables\Columns\TextColumn::make('suggested_price')
                            ->label('Venta al público')
                            ->formatStateUsing(fn ($state) => 'Venta al público: '.\Illuminate\Support\Number::currency((float) $state, 'MXN', 'es_MX').' MXN')
                            ->extraAttributes(['class' => 'font-mono tabular-nums text-right'])
                            ->color('gray'),

                        Tables\Columns\TextColumn::make('processing_time')
                            ->icon('heroicon-m-clock')
                            ->color('gray')
                            ->size('sm'),
                            
                        Tables\Columns\TextColumn::make('description')
                            ->limit(80)
                            ->color('gray')
                            ->size('sm')
                            ->searchable(),
                        ViewColumn::make('availability_overlay')
                            ->view('filament.columns.service-availability-overlay')
                            ->extraAttributes(['class' => 'absolute inset-0 z-10']),
                    ])->space(2)->extraAttributes(['class' => 'p-5']),
                ])->space(0)->extraAttributes(fn (?Service $record): array => $record ? [
                    'class' => 'relative bg-white dark:bg-gray-800 rounded-xl shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden transform transition hover:shadow-lg hover:-translate-y-1 duration-300 ' . ($record->is_maintenance ? 'opacity-60' : ''),
                ] : []),
            ])
            ->groups([
                Tables\Grouping\Group::make('category.name')
                    ->label('Categoría')
                    ->collapsible()
                    ->titlePrefixedWithLabel(false),
            ])
            ->defaultGroup('category.name')
            ->filters([
            ])
            ->actions([
                Tables\Actions\Action::make('edit')
                    ->label('Editar Servicio')
                    ->icon('heroicon-m-pencil-square')
                    ->color('gray')
                    ->url(fn (?Service $record) => $record ? "/admin/services/{$record->id}/edit" : '#')
                    ->visible(fn () => auth()->user()->is_admin)
                    ->extraAttributes(['class' => 'w-full justify-center mb-2 mx-4']),

                Tables\Actions\Action::make('hire')
                    ->label(fn () => auth()->user()->is_admin ? 'Solicitar (Gratis)' : 'Contratar Servicio')
                    ->icon('heroicon-m-shopping-bag')
                    ->button()
                    ->size('lg')
                    ->color('primary')
                    ->disabled(fn (?Service $record): bool => ! $record || ! $record->isAvailable())
                    ->url(fn (?Service $record) => $record ? route('filament.dashboard.pages.buy-service') . '?service=' . $record->id : '#')
                    ->extraAttributes(['class' => 'w-full justify-center mb-4 mx-4']),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServices::route('/'),
        ];
    }
}