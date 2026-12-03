<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\InventoryMovements\InventoryMovementResource;
use App\Filament\Resources\ItemRequests\ItemRequestResource;
use App\Filament\Resources\Items\ItemResource;
use App\Filament\Resources\ProductionBatches\ProductionBatchResource;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ItemRequest;
use App\Models\ProductionBatch;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class DashboardStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $today = today();

        $incomingToday = InventoryMovement::query()->incoming()->whereDate('occurred_at', $today)->count();
        $outgoingToday = InventoryMovement::query()->outgoing()->whereDate('occurred_at', $today)->count();

        $runningBatches = ProductionBatch::query()
            ->where('status', ProductionBatch::STATUS_RUNNING)
            ->count();
        $completedBatchesToday = ProductionBatch::query()
            ->where('status', ProductionBatch::STATUS_COMPLETED)
            ->whereDate('finished_at', $today)
            ->count();

        $pendingRequests = ItemRequest::query()->where('status', ItemRequest::STATUS_PENDING)->count();
        $processingRequests = ItemRequest::query()->where('status', ItemRequest::STATUS_PROCESSING)->count();
        $activeRequests = $pendingRequests + $processingRequests;

        $itemsInStock = Item::query()
            ->whereHas('inventoryBalances', fn (Builder $query): Builder => $query->where('quantity_on_hand', '>', 0))
            ->count();

        return [
            Stat::make('Total barang', Item::query()->count())
                ->description(number_format($itemsInStock, 0, ',', '.').' barang berstok')
                ->descriptionIcon('heroicon-o-check-circle')
                ->icon('heroicon-o-cube')
                ->url(ItemResource::getUrl('index')),
            Stat::make('Transaksi hari ini', $incomingToday + $outgoingToday)
                ->description("{$incomingToday} masuk · {$outgoingToday} keluar")
                ->descriptionIcon('heroicon-o-arrows-right-left')
                ->icon('heroicon-o-arrows-right-left')
                ->chart($this->dailyMovementCounts())
                ->chartColor('warning')
                ->url(InventoryMovementResource::getUrl('index')),
            Stat::make('Batch berjalan', $runningBatches)
                ->description("{$completedBatchesToday} selesai hari ini")
                ->descriptionIcon('heroicon-o-check-badge')
                ->icon('heroicon-o-play-circle')
                ->url(ProductionBatchResource::getUrl('index')),
            Stat::make('Permintaan baru', $activeRequests)
                ->description("{$pendingRequests} menunggu · {$processingRequests} diproses")
                ->descriptionIcon('heroicon-o-clock')
                ->descriptionColor($activeRequests > 0 ? 'warning' : null)
                ->icon('heroicon-o-clipboard-document-list')
                ->url(ItemRequestResource::getUrl('index')),
        ];
    }

    /**
     * Jumlah transaksi tujuh hari terakhir untuk grafik mini pada kartu KPI.
     *
     * @return array<string, int>
     */
    protected function dailyMovementCounts(): array
    {
        $start = today()->subDays(6)->startOfDay();

        $counts = InventoryMovement::query()
            ->where('occurred_at', '>=', $start)
            ->selectRaw('DATE(occurred_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return collect(range(6, 0))
            ->mapWithKeys(function (int $daysAgo) use ($counts): array {
                $date = today()->subDays($daysAgo);

                return [$date->translatedFormat('d M') => (int) ($counts[$date->toDateString()] ?? 0)];
            })
            ->all();
    }
}
