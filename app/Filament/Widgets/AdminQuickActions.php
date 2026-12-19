<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\DepositRequestResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\ServiceResource;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminQuickActions extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 0;

    protected ?string $heading = 'Accesos rápidos';

    protected function getStats(): array
    {
        return [
            Stat::make('Catálogo', 'Gestionar servicios')
                ->icon('heroicon-m-squares-2x2')
                ->description('Precios y formularios')
                ->url(ServiceResource::getUrl('index'))
                ->extraAttributes(['class' => 'se-quick-action']),
            Stat::make('Catálogo', 'Nuevo servicio')
                ->icon('heroicon-m-plus-circle')
                ->description('Crear un trámite')
                ->url(ServiceResource::getUrl('create'))
                ->extraAttributes(['class' => 'se-quick-action']),
            Stat::make('Operaciones', 'Revisar pedidos')
                ->icon('heroicon-m-clipboard-document-list')
                ->description('Solicitudes y resultados')
                ->url(OrderResource::getUrl('index'))
                ->extraAttributes(['class' => 'se-quick-action']),
            Stat::make('Finanzas', 'Revisar recargas')
                ->icon('heroicon-m-credit-card')
                ->description('Validar comprobantes')
                ->url(DepositRequestResource::getUrl('index'))
                ->extraAttributes(['class' => 'se-quick-action']),
        ];
    }
}
