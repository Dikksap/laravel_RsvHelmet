@use('Illuminate\Support\Number')

@php
    $summary = $this->getStockCardSummary();

    $format = fn (float|int|null $value): string => Number::format(
        (float) $value,
        maxPrecision: 3,
        locale: app()->getLocale(),
    );

    $isSingleScope = $summary['item'] !== null && $summary['warehouse'] !== null;
@endphp

<x-filament-panels::page>
    {{-- Identitas dan ringkasan kartu stok --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-white/5">
        <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-start gap-3">
                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                    <x-filament::icon icon="heroicon-o-clipboard-document-list" class="h-5 w-5" />
                </span>

                <div class="min-w-0">
                    @if ($summary['item'] !== null)
                        <div class="truncate text-sm font-semibold text-gray-950 dark:text-white">
                            {{ $summary['item']->item_code }} — {{ $summary['item']->item_name }}
                        </div>
                    @else
                        <div class="text-sm font-semibold text-gray-950 dark:text-white">
                            Semua barang
                        </div>
                    @endif

                    <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                        <x-filament::icon icon="heroicon-m-building-storefront" class="h-3.5 w-3.5" />
                        <span>{{ $summary['warehouse']?->name ?? 'Semua gudang' }}</span>

                        <span aria-hidden="true">•</span>

                        <span>{{ $format($summary['transactions']) }} transaksi</span>
                    </div>
                </div>
            </div>

            <div class="flex-none rounded-lg bg-gray-50 px-4 py-2 text-right dark:bg-white/5">
                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Stok saat ini</div>
                <div class="text-2xl leading-tight font-bold text-primary-600 dark:text-primary-400">
                    {{ $format($summary['current_stock']) }}
                </div>
            </div>
        </div>

        <dl class="grid grid-cols-2 divide-x divide-gray-200 border-t border-gray-200 text-center dark:divide-white/10 dark:border-white/10">
            <div class="px-3 py-3">
                <dt class="text-xs text-gray-500 dark:text-gray-400">Total masuk</dt>
                <dd class="text-sm font-semibold text-success-600 dark:text-success-400">
                    +{{ $format($summary['total_in']) }}
                </dd>
            </div>

            <div class="px-3 py-3">
                <dt class="text-xs text-gray-500 dark:text-gray-400">Total keluar</dt>
                <dd class="text-sm font-semibold text-danger-600 dark:text-danger-400">
                    −{{ $format($summary['total_out']) }}
                </dd>
            </div>
        </dl>
    </div>

    @unless ($isSingleScope)
        <div class="flex items-start gap-3 rounded-lg border border-primary-200 bg-primary-50 px-4 py-3 text-xs leading-relaxed text-primary-800 dark:border-primary-500/30 dark:bg-primary-500/10 dark:text-primary-200">
            <x-filament::icon icon="heroicon-m-information-circle" class="mt-px h-4 w-4 flex-none" />

            <p>
                Saldo berjalan dihitung per barang dan per gudang, sehingga angkanya bisa meloncat bila tabel memuat banyak barang.
                Pilih <span class="font-semibold">satu barang</span> dan <span class="font-semibold">satu gudang</span> pada filter
                untuk membaca satu alur kartu stok yang utuh.
            </p>
        </div>
    @endunless

    {{ $this->table }}
</x-filament-panels::page>
