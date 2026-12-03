<?php

namespace App\Filament\Widgets;

use App\Models\InventoryMovement;
use Filament\Widgets\ChartWidget;

class StockFlowChart extends ChartWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Arus stok 14 hari';

    protected ?string $description = 'Total kuantitas barang masuk dan keluar per hari.';

    protected ?string $maxHeight = '240px';

    protected string $color = 'warning';

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $incomingTypes = InventoryMovement::incomingTypes();
        $outgoingTypes = InventoryMovement::outgoingTypes();

        $rows = InventoryMovement::query()
            ->whereBetween('occurred_at', [today()->subDays(13)->startOfDay(), today()->endOfDay()])
            ->selectRaw('DATE(occurred_at) as day, type, SUM(quantity) as total')
            ->groupBy('day', 'type')
            ->get();

        $incoming = [];
        $outgoing = [];

        foreach ($rows as $row) {
            $day = (string) $row->day;

            if (in_array($row->type, $incomingTypes, true)) {
                $incoming[$day] = ($incoming[$day] ?? 0) + (float) $row->total;
            } elseif (in_array($row->type, $outgoingTypes, true)) {
                $outgoing[$day] = ($outgoing[$day] ?? 0) + (float) $row->total;
            }
        }

        $days = collect(range(13, 0))->map(fn (int $daysAgo): array => [
            'label' => today()->subDays($daysAgo)->translatedFormat('d M'),
            'date' => today()->subDays($daysAgo)->toDateString(),
        ]);

        return [
            'datasets' => [
                [
                    'label' => 'Masuk',
                    'data' => $days->map(fn (array $day): float => round($incoming[$day['date']] ?? 0, 2))->all(),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                    'borderWidth' => 2,
                    'pointRadius' => 0,
                    'pointHoverRadius' => 4,
                ],
                [
                    'label' => 'Keluar',
                    'data' => $days->map(fn (array $day): float => round($outgoing[$day['date']] ?? 0, 2))->all(),
                    'borderColor' => '#64748b',
                    'backgroundColor' => 'rgba(100, 116, 139, 0.08)',
                    'fill' => true,
                    'tension' => 0.35,
                    'borderWidth' => 2,
                    'pointRadius' => 0,
                    'pointHoverRadius' => 4,
                ],
            ],
            'labels' => $days->pluck('label')->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'interaction' => [
                'mode' => 'index',
                'intersect' => false,
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                    'align' => 'end',
                    'labels' => [
                        'boxWidth' => 8,
                        'boxHeight' => 8,
                        'usePointStyle' => true,
                        'pointStyle' => 'circle',
                    ],
                ],
            ],
            'scales' => [
                'x' => [
                    'grid' => ['display' => false],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'grid' => ['borderDash' => [4, 4]],
                ],
            ],
        ];
    }
}
