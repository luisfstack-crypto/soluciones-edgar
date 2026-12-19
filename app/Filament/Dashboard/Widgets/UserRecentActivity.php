<?php

namespace App\Filament\Dashboard\Widgets;

use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class UserRecentActivity extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = ['default' => 'full', 'xl' => 1];
    protected static ?string $heading = 'Actividad reciente';

    public function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Sin pedidos recientes')
            ->emptyStateDescription('Los nuevos pedidos aparecerán aquí.')
            ->query(
                Order::query()->where('user_id', auth()->id())->latest()->limit(5)
            )
            ->columns([
                Tables\Columns\Layout\Split::make([
                    Tables\Columns\Layout\Stack::make([
                        Tables\Columns\TextColumn::make('service.name')->wrap()
                            ->label('Servicio'),
                        Tables\Columns\TextColumn::make('created_at')->wrap()
                            ->label('Hace')
                            ->since()
                            ->dateTimeTooltip()->color('gray'),
                    ])->space(1),
                    Tables\Columns\TextColumn::make('status')->wrap()
                        ->label('Estado')
                        ->badge()
                        ->icon(fn (string $state): string => match ($state) {
                            'pending' => 'heroicon-m-clock',
                            'processing' => 'heroicon-m-arrow-path',
                            'completed', 'approved' => 'heroicon-m-check-circle',
                            'rejected' => 'heroicon-m-x-circle',
                            default => 'heroicon-m-information-circle',
                        })
                        ->color(fn (string $state): string => match ($state) {
                            'pending' => 'gray',
                            'processing' => 'info',
                            'completed' => 'success',
                            'rejected' => 'danger',
                        })
                        ->formatStateUsing(fn (string $state): string => match ($state) {
                            'pending' => 'Pendiente',
                            'processing' => 'En proceso',
                            'completed' => 'Completado',
                            'rejected' => 'Rechazado',
                            default => $state,
                        })->grow(false),
                ])->from('sm'),
            ]);
    }
}
