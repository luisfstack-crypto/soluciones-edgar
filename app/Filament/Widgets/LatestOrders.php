<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestOrders extends BaseWidget
{
    protected static ?int $sort = 3;
    
    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Últimos Pedidos';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Order::query()
                    ->latest()
                    ->limit(5)
            )
            ->columns([
                Tables\Columns\Layout\Stack::make([
                    Tables\Columns\TextColumn::make('user.name')->wrap()
                        ->label('Cliente')
                        ->sortable(),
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
                    Tables\Columns\TextColumn::make('created_at')->wrap()
                        ->label('Fecha')
                        ->dateTime('d M Y, H:i'),
                ])->space(1),
            ])
            ->paginated(false);
    }
}
