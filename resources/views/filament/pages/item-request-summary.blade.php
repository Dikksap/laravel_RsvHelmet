@use('Illuminate\Support\Number')

<x-filament-panels::page>
    @php
        $stats = $this->getSummaryStats();

        $format = fn (float|int|null $value): string => Number::format(
            (float) $value,
            maxPrecision: 3,
            locale: app()->getLocale(),
        );
    @endphp

    {{-- Ringkasan Statistik Compact --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900">
            <div class="text-xs text-gray-500 dark:text-gray-400">Barang diminta</div>
            <div class="text-xl font-bold text-gray-950 dark:text-white">{{ $format($stats['items']) }}</div>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900">
            <div class="text-xs text-warning-600 dark:text-warning-400">Belum disetujui</div>
            <div class="text-xl font-bold text-warning-600 dark:text-warning-400">{{ $format($stats['pending_quantity']) }}</div>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900">
            <div class="text-xs text-emerald-600 dark:text-emerald-400">Sudah disetujui</div>
            <div class="text-xl font-bold text-emerald-600 dark:text-emerald-400">{{ $format($stats['approved_quantity']) }}</div>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900">
            <div class="text-xs text-primary-600 dark:text-primary-400">Stok tersedia</div>
            <div class="text-xl font-bold {{ $stats['available_stock'] > 0 ? 'text-primary-600 dark:text-primary-400' : 'text-danger-600 dark:text-danger-400' }}">
                {{ $format($stats['available_stock']) }}
            </div>
        </div>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
