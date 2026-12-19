<?php

namespace App\Filament\Widgets;

use App\Models\DepositRequest;
use App\Models\Order;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class StatsOverview extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected ?string $heading = 'Estado de la operación';

    protected function getStats(): array
    {
        $user = auth()->user();

        if ($user->is_admin) {
            $pendingDeposits = DepositRequest::where('status', 'pending');
            $pendingAmount = $pendingDeposits->sum('amount');
            $pendingCount = $pendingDeposits->count();

            return [
                Stat::make('Total de pedidos', Number::format(Order::count(), locale: 'es_MX'))
                    ->icon('heroicon-m-shopping-bag')
                    ->description('Solicitudes registradas')
                    ->color('primary'),
                Stat::make('Recargas por aprobar', Number::currency((float) $pendingAmount, 'MXN', 'es_MX'))
                    ->icon('heroicon-m-banknotes')
                    ->description($pendingCount . ' recargas en espera de validación')
                    ->color('warning'),
                Stat::make('Pedidos pendientes', Number::format(Order::where('status', 'pending')->count(), locale: 'es_MX'))
                    ->icon('heroicon-m-clock')
                    ->description('Solicitudes que requieren atención')
                    ->color('danger'),
                Stat::make('Clientes registrados', Number::format(User::where('is_admin', false)->count(), locale: 'es_MX'))
                    ->icon('heroicon-m-users')
                    ->description('Usuarios de la plataforma')
                    ->color('success'),
            ];
        }

        return [
            Stat::make('Saldo disponible', Number::currency((float) $user->balance, 'MXN', 'es_MX'))
                ->icon('heroicon-m-banknotes')
                ->description('Fondos disponibles para servicios')
                ->color('success'),
            Stat::make('Mis pedidos', $user->orders()->count())
                ->icon('heroicon-m-document-text')
                ->description('Historial acumulado')
                ->color('primary'),
            Stat::make('En proceso', $user->orders()->whereIn('status', ['pending', 'processing'])->count())
                ->icon('heroicon-m-clock')
                ->description('Pedidos activos')
                ->color('warning'),
        ];
    }
}
