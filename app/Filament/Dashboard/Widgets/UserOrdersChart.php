<?php

namespace App\Filament\Dashboard\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;

class UserOrdersChart extends ChartWidget
{
    protected static bool $isLazy = false;

    protected static string $view = 'filament.widgets.order-activity-chart';

    protected static ?string $heading = 'Mis pedidos de los últimos 7 días';
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = ['default' => 'full', 'xl' => 1];

    protected function getData(): array
    {
        $user = auth()->user();
        $labels = [];
        $counts = [];
        
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $labels[] = $date->isoFormat('D MMM');
            $dateStr = $date->format('Y-m-d');
            
            $counts[] = $user->orders()->whereDate('created_at', $dateStr)->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Pedidos',
                    'data' => $counts,
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.1)',
                    'fill' => true,
                    'tension' => 0.4,
                ],
            ],
            'labels' => $labels,
        ];
    }

    public function getDescription(): ?string
    {
        $counts = array_column($this->getCachedData()['datasets'], 'data');

        return array_sum(array_map('array_sum', $counts)) === 0
            ? 'Sin movimientos en este periodo.'
            : null;
    }

    protected function getOptions(): array
    {
        return ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
