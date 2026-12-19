<?php

namespace App\Filament\Dashboard\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;
use Illuminate\Support\HtmlString;

class UserStatsOverview extends BaseWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = 'Resumen de tu cuenta';

    protected function getStats(): array
    {
        $user = auth()->user();
        $isAdmin = $user->is_admin;
        $receivedBonus = $isAdmin ? 0 : $user->transactions()->where('type', 'bono_promocion')->sum('amount');
        $balance = Number::currency((float) $user->balance, 'MXN', 'es_MX');
        $investment = Number::currency((float) $user->transactions()->where('type', 'purchase')->sum(\DB::raw('ABS(amount)')), 'MXN', 'es_MX');
        $activeRequests = $user->orders()->whereIn('status', ['pending', 'processing'])->count()
            + $user->depositRequests()->where('status', 'pending')->count();

        return [
            Stat::make('Saldo disponible', $isAdmin ? 'Ilimitado' : $balance)
                ->icon('heroicon-m-banknotes')
                ->description($isAdmin ? 'Acceso de administración' : 'Fondos disponibles para contratar'),
            Stat::make('Bono promocional recibido', Number::currency((float) $receivedBonus, 'MXN', 'es_MX'))
                ->icon('heroicon-m-gift')
                ->description('Importe acumulado acreditado al saldo'),
            Stat::make('Trámites en curso', Number::format($activeRequests, locale: 'es_MX'))
                ->icon('heroicon-m-clock')
                ->description('Servicios y recargas en proceso'),
            Stat::make('Total de pedidos', Number::format($user->orders()->count(), locale: 'es_MX'))
                ->icon('heroicon-m-document-text')
                ->description(new HtmlString('Inversión: <span class="se-money font-semibold">' . e($investment) . '</span>')),
        ];
    }
}
