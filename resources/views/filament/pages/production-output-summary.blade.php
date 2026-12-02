@use('Illuminate\Support\Number')

<x-filament-panels::page>
    @php
        $summaries = $this->getDivisionSummaries();

        $format = fn (float|int|null $value): string => Number::format(
            (float) $value,
            maxPrecision: 3,
            locale: app()->getLocale(),
        );
    @endphp

    @if ($summaries !== [])
        {{-- Total hasil produksi per divisi, mengikuti filter tabel yang aktif. --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($summaries as $summary)
                <div class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900">
                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $summary['division'] }}</div>
                    <div class="text-xl font-bold text-primary-600 dark:text-primary-400">{{ $format($summary['quantity']) }}</div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $summary['movements'] }} catatan hasil produksi</div>
                </div>
            @endforeach
        </div>
    @endif

    {{ $this->table }}
</x-filament-panels::page>
