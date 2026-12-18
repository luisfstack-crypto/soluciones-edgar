<?php

namespace App\Filament\Dashboard\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;

class UserStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $user = auth()->user();

        $isAdmin = $user->is_admin;

        $receivedBonus = $isAdmin ? 0 : $user->transactions()->where('type', 'bono_promocion')->sum('amount');
        $balance = Number::currency((float) $user->balance, 'MXN', 'es_MX');
        $bonus = Number::currency((float) $receivedBonus, 'MXN', 'es_MX');
        $investment = Number::currency((float) $user->transactions()->where('type', 'purchase')->sum(\DB::raw('ABS(amount)')), 'MXN', 'es_MX');

        return [
            Stat::make('Saldo disponible', $isAdmin ? 'Ilimitado' : new HtmlString(
                '<span class="block break-words text-right font-mono text-2xl tabular-nums">' . e($balance) . '</span>'
            ))
                ->description($isAdmin ? 'Acceso total administrador' : ($receivedBonus > 0
                    ? new HtmlString(
                        '<span class="block text-gray-700 dark:text-gray-300">Bono promocional recibido (acumulado)</span>'
                        . '<span class="block text-right font-mono font-semibold tabular-nums text-gray-950 dark:text-white">' . e($bonus) . '</span>'
                    )
                    : 'Fondos disponibles para contratar'))
                ->descriptionIcon($isAdmin ? 'heroicon-m-shield-check' : 'heroicon-m-banknotes')
                ->color($isAdmin ? 'primary' : 'success')
                ->extraAttributes([
                    'class' => 'transition-transform duration-200 [@media(hover:hover)]:hover:scale-105 motion-reduce:transition-none motion-reduce:[@media(hover:hover)]:hover:transform-none',
                ]),

            Stat::make('Trámites en Curso', 
                $user->orders()->whereIn('status', ['pending', 'processing'])->count() + 
                $user->depositRequests()->where('status', 'pending')->count()
            )
                ->description('Servicios y recargas en proceso')
                ->descriptionIcon('heroicon-m-clock')
                ->chart([2, 4, 3, 5, 4, 6, 2])
                ->color('warning')
                ->extraAttributes([
                    'class' => 'transition-transform duration-200 [@media(hover:hover)]:hover:scale-105 motion-reduce:transition-none motion-reduce:[@media(hover:hover)]:hover:transform-none',
                ]),

            Stat::make('Total Pedidos', $user->orders()->count())
                ->description('Historial acumulado de servicios')
                ->descriptionIcon('heroicon-m-check-badge')
                ->chart([5, 10, 8, 12, 7, 15, 10])
                ->color('primary')
                ->extraAttributes([
                    'class' => 'transition-transform duration-200 [@media(hover:hover)]:hover:scale-105 motion-reduce:transition-none motion-reduce:[@media(hover:hover)]:hover:transform-none',
                ]),

            Stat::make('Inversión Total', new HtmlString(
                '<span class="block break-words text-right font-mono text-2xl tabular-nums">' . e($investment) . '</span>'
            ))
                ->description('Monto total invertido en servicios')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->chart([50, 150, 200, 450, 300, 600, 800])
                ->color('info')
                ->extraAttributes([
                    'class' => 'transition-transform duration-200 [@media(hover:hover)]:hover:scale-105 motion-reduce:transition-none motion-reduce:[@media(hover:hover)]:hover:transform-none',
                ]),
        ];
    }
}
