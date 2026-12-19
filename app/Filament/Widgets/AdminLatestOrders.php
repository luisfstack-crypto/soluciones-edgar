<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class AdminLatestOrders extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = ['default' => 'full', 'xl' => 1];
    protected static ?string $heading = 'Últimos Pedidos del Sistema';

    public function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Sin pedidos recientes')
            ->emptyStateDescription('Los nuevos pedidos aparecerán aquí.')
            ->query(
                Order::query()->latest()->limit(5)
            )
            ->columns([
                Tables\Columns\Layout\Stack::make([
                    Tables\Columns\TextColumn::make('user.name')->wrap()
                        ->label('Cliente'),
                    Tables\Columns\TextColumn::make('service.name')->wrap()
                        ->label('Servicio'),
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
                        }),
                ])->space(1),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('Ver')
                    ->icon('heroicon-m-eye')
                    ->url(fn (Order $record): string => "/admin/orders/{$record->id}/edit"),
            ]);
    }
}
