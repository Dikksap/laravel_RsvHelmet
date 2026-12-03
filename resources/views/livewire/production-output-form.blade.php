<div class="space-y-4">
    <!-- Page Heading -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Formulir Hasil Produksi</h1>
            <p class="text-xs text-slate-500">Catat barang hasil produksi yang masuk ke gudang, lengkap dengan pemotongan materialnya.</p>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-600">
            <span class="size-1.5 rounded-full bg-emerald-500"></span>
            {{ now()->translatedFormat('d M Y') }}
        </span>
    </div>

    @if ($submitted)
        <!-- Submission Confirmation -->
        <div class="overflow-hidden rounded-xl border border-emerald-200 bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-100 bg-emerald-50/70 px-4 py-3.5 sm:px-5">
                <div class="flex items-center gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white shadow-xs">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-emerald-900">Hasil produksi tercatat</p>
                        <p class="text-xs text-emerald-700">
                            {{ $recordedMovements->count() }} barang sudah masuk ke gudang hasil produksi &middot; Divisi {{ $divisionName }} &middot; Dicatat oleh {{ $recorder_name }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-3 p-4 sm:p-5">
                <dl class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                    @foreach ($recordedMovements as $movement)
                        <div class="px-3 py-2.5 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="min-w-0 truncate font-medium text-slate-800">
                                    {{ $movement->item?->item_name ?? 'Barang' }}
                                    <span class="ml-1 font-mono text-[11px] font-normal text-slate-500">{{ $movement->item?->item_code }}</span>
                                </dt>
                                <dd class="shrink-0 font-semibold text-emerald-700">
                                    +{{ \Illuminate\Support\Number::format((float) $movement->quantity, maxPrecision: 3, locale: app()->getLocale()) }}
                                    <span class="text-xs font-normal text-slate-500">{{ $movement->item?->baseUom?->code }}</span>
                                </dd>
                            </div>
                            <p class="mt-0.5 text-[11px] text-slate-500">
                                Gudang hasil: {{ $movement->warehouse?->name ?? '—' }}
                                &middot; Batch: {{ $movement->productionBatch?->batch_code ?? '—' }}
                                &middot; {{ $movement->child_movements_count > 0 ? 'Material dipotong' : 'Material tidak dipotong' }}
                            </p>
                        </div>
                    @endforeach
                </dl>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        wire:click="createAnother"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300"
                    >
                        <svg class="size-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Catat hasil produksi lain
                    </button>

                    <a
                        href="{{ url('/') }}"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold text-slate-500 transition hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-300"
                    >
                        Kembali ke beranda
                    </a>
                </div>
            </div>
        </div>
    @else
        <form wire:submit="submit" class="space-y-4">
            <!-- Recorder Identity -->
            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Data pencatat</h2>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="recorder_name" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                            Nama pencatat <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="recorder_name"
                            type="text"
                            wire:model="recorder_name"
                            autocomplete="name"
                            placeholder="Nama lengkap"
                            class="block w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs outline-none transition placeholder:text-slate-400 focus:border-slate-800 focus:ring-2 focus:ring-slate-200 @error('recorder_name') border-red-300 ring-2 ring-red-100 @else border-slate-300 @enderror"
                        >
                        @error('recorder_name')
                            <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="occurred_at" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                            Tanggal &amp; waktu <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="occurred_at"
                            type="datetime-local"
                            wire:model="occurred_at"
                            class="block w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs outline-none transition focus:border-slate-800 focus:ring-2 focus:ring-slate-200 @error('occurred_at') border-red-300 ring-2 ring-red-100 @else border-slate-300 @enderror"
                        >
                        @error('occurred_at')
                            <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="note" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                            Catatan <span class="font-normal normal-case text-slate-400">(opsional)</span>
                        </label>
                        <textarea
                            id="note"
                            wire:model="note"
                            rows="2"
                            placeholder="Keterangan tambahan untuk tim gudang"
                            class="block w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs outline-none transition placeholder:text-slate-400 focus:border-slate-800 focus:ring-2 focus:ring-slate-200 @error('note') border-red-300 ring-2 ring-red-100 @else border-slate-300 @enderror"
                        ></textarea>
                        @error('note')
                            <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <!-- Division -->
            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Divisi produksi</h2>

                <div>
                    <label for="division_id" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                        Divisi <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <select
                            id="division_id"
                            wire:model.live="division_id"
                            class="block w-full appearance-none rounded-lg border bg-white px-3 py-2 pr-8 text-sm text-slate-900 shadow-2xs outline-none transition focus:border-slate-800 focus:ring-2 focus:ring-slate-200 @error('division_id') border-red-300 ring-2 ring-red-100 @else border-slate-300 @enderror"
                        >
                            <option value="">Pilih divisi</option>
                            @foreach ($divisions as $division)
                                <option value="{{ $division->getKey() }}">{{ $division->name }}</option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-500">
                        Menentukan gudang material, gudang hasil, dan batch dari Pengaturan Produksi. Daftar barang tidak dibatasi divisi.
                    </p>
                    @error('division_id')
                        <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </section>

            <!-- Production Output Lines -->
            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:p-5">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-semibold text-slate-900">Barang hasil produksi</h2>
                        @if (filled($division_id))
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ count($lines) }}</span>
                        @endif
                    </div>

                    @if (filled($division_id))
                        <button
                            type="button"
                            wire:click="addLine"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50 hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-300"
                        >
                            <svg class="size-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Tambah barang
                        </button>
                    @endif
                </div>

                @error('lines')
                    <div class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700">
                        {{ $message }}
                    </div>
                @enderror

                @if (blank($division_id))
                    <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50/60 px-3 py-6 text-center">
                        <p class="text-xs font-semibold text-slate-700">Pilih divisi terlebih dahulu</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">Pilih divisi agar gudang material, gudang hasil, dan batch dari Pengaturan Produksi bisa dimuat.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($lines as $index => $line)
                            @php($selectedItem = $items->firstWhere('id', $line['item_id']))
                            @php($preview = $previews[$index] ?? null)

                            <div
                                wire:key="output-line-{{ $line['key'] }}"
                                class="rounded-lg border border-slate-200 bg-slate-50/60 p-3"
                            >
                                <div class="flex items-start gap-2">
                                    <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-md bg-slate-900 text-[10px] font-bold text-white">
                                        {{ $index + 1 }}
                                    </span>

                                    <div class="min-w-0 flex-1 space-y-2">
                                        <!-- Item -->
                                        <div class="relative">
                                            <label for="item-{{ $line['key'] }}" class="sr-only">Barang</label>

                                            @if (filled($line['item_id']))
                                                <div class="flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50/70 px-3 py-2">
                                                    <div class="flex min-w-0 items-center gap-2">
                                                        <svg class="size-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                        </svg>
                                                        <p class="truncate text-sm font-medium text-slate-900">
                                                            {{ $selectedItem?->item_name ?? 'Barang terpilih' }}
                                                        </p>
                                                        <span class="hidden shrink-0 rounded border border-slate-200 bg-white px-1.5 py-0.5 font-mono text-[10px] text-slate-500 sm:inline-block">
                                                            {{ $selectedItem?->item_code }}
                                                        </span>
                                                    </div>

                                                    <button
                                                        type="button"
                                                        wire:click="clearSelectedItem({{ $index }})"
                                                        class="shrink-0 rounded-md px-2 py-1 text-[11px] font-semibold text-slate-500 transition hover:bg-white hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-300"
                                                        title="Ganti barang"
                                                    >
                                                        Ganti
                                                    </button>
                                                </div>
                                            @else
                                                <div class="relative">
                                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                                        </svg>
                                                    </div>
                                                    <input
                                                        id="item-{{ $line['key'] }}"
                                                        type="text"
                                                        wire:model.live.debounce.300ms="lines.{{ $index }}.item_query"
                                                        autocomplete="off"
                                                        placeholder="Cari nama atau kode barang hasil produksi"
                                                        class="block w-full rounded-lg border bg-white py-2 pl-8 pr-3 text-sm text-slate-900 shadow-2xs outline-none transition placeholder:text-slate-400 focus:border-slate-800 focus:ring-2 focus:ring-slate-200 @error("lines.$index.item_id") border-red-300 ring-2 ring-red-100 @else border-slate-300 @enderror"
                                                    >
                                                </div>

                                                @if (filled($line['item_query']))
                                                    @if (($searchResults[$index] ?? collect())->isNotEmpty())
                                                        <div class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                                                            <p class="px-3 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                                                Barang dengan komposisi ({{ count($searchResults[$index]) }})
                                                            </p>
                                                            <ul class="divide-y divide-slate-100">
                                                                @foreach ($searchResults[$index] as $result)
                                                                    <li>
                                                                        <button
                                                                            type="button"
                                                                            wire:key="result-{{ $line['key'] }}-{{ $result->getKey() }}"
                                                                            wire:click="selectItem({{ $index }}, '{{ $result->getKey() }}')"
                                                                            class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left transition hover:bg-slate-50"
                                                                        >
                                                                            <span class="min-w-0">
                                                                                <span class="block truncate text-sm font-medium text-slate-900">{{ $result->item_name }}</span>
                                                                                <span class="block text-[11px] text-slate-500">
                                                                                    {{ $result->item_code }}
                                                                                    &middot; {{ $result->division?->name ?? 'Tanpa divisi' }}
                                                                                </span>
                                                                            </span>
                                                                            <span class="shrink-0 font-mono text-[11px] text-slate-500">{{ $result->baseUom?->code ?? '—' }}</span>
                                                                        </button>
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        </div>
                                                    @else
                                                        <p class="mt-1 text-[11px] text-amber-700">
                                                            Tidak ada barang aktif dengan komposisi yang cocok.
                                                        </p>
                                                    @endif
                                                @endif
                                            @endif
                                        </div>

                                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-[8.5rem_1fr]">
                                            <!-- Quantity -->
                                            <div class="relative">
                                                <label for="quantity-{{ $line['key'] }}" class="sr-only">Jumlah</label>
                                                <input
                                                    id="quantity-{{ $line['key'] }}"
                                                    type="number"
                                                    step="0.001"
                                                    min="0.001"
                                                    inputmode="decimal"
                                                    wire:model.live.debounce.500ms="lines.{{ $index }}.quantity"
                                                    placeholder="Jumlah"
                                                    class="block w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs outline-none transition placeholder:text-slate-400 focus:border-slate-800 focus:ring-2 focus:ring-slate-200 @error("lines.$index.quantity") border-red-300 ring-2 ring-red-100 @else border-slate-300 @enderror {{ ($preview['unit'] ?? null) ? 'pr-12' : '' }}"
                                                >
                                                @if ($preview['unit'] ?? null)
                                                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-[11px] font-semibold uppercase text-slate-400">
                                                        {{ $preview['unit'] }}
                                                    </span>
                                                @endif
                                            </div>

                                            <!-- Material Toggle -->
                                            <div>
                                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs transition hover:border-slate-400">
                                                    <input
                                                        type="checkbox"
                                                        wire:model.live="lines.{{ $index }}.consume_materials"
                                                        class="size-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                    >
                                                    <span class="min-w-0">
                                                        <span class="block text-xs font-semibold text-slate-800">Potong material sesuai komposisi</span>
                                                        <span class="block text-[10px] text-slate-500">Nonaktif: hanya barang hasil yang masuk ke gudang.</span>
                                                    </span>
                                                </label>
                                            </div>
                                        </div>

                                        <!-- Line Preview -->
                                        @if ($preview)
                                            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-[11px] text-slate-600">
                                                <p>
                                                    Divisi: <span class="font-semibold text-slate-800">{{ $preview['division'] }}</span>
                                                    &middot; Gudang hasil: <span class="font-semibold text-slate-800">{{ $preview['output_warehouse'] ?? '—' }}</span>
                                                    &middot; Batch: <span class="font-semibold text-slate-800">{{ $preview['batch'] ?? '—' }}</span>
                                                    @if ($preview['consume'])
                                                        &middot; Gudang material: <span class="font-semibold text-slate-800">{{ $preview['material_warehouse'] ?? '—' }}</span>
                                                    @else
                                                        &middot; <span class="font-semibold text-amber-700">material tidak dipotong</span>
                                                    @endif
                                                </p>

                                                @if ($preview['missing'] !== [])
                                                    <p class="mt-1 font-semibold text-red-600">
                                                        Pengaturan produksi belum lengkap: {{ implode(', ', $preview['missing']) }}. Hubungi admin untuk melengkapi Pengaturan Produksi.
                                                    </p>
                                                @elseif ($preview['consume'])
                                                    @if ((float) ($line['quantity'] ?? 0) <= 0)
                                                        <p class="mt-1 text-slate-500">Isi jumlah hasil produksi untuk melihat kebutuhan material.</p>
                                                    @elseif ($preview['materials'] === [])
                                                        <p class="mt-1 text-slate-500">Barang ini belum memiliki komposisi aktif, sehingga tidak ada material yang dipotong.</p>
                                                    @else
                                                        <ul class="mt-1 space-y-0.5">
                                                            @foreach ($preview['materials'] as $material)
                                                                <li>
                                                                    {{ $material['code'] }} — {{ $material['name'] }}:
                                                                    butuh <span class="font-semibold text-slate-800">{{ \Illuminate\Support\Number::format((float) $material['required'], maxPrecision: 3, locale: app()->getLocale()) }}</span>
                                                                    &middot; stok {{ \Illuminate\Support\Number::format((float) $material['on_hand'], maxPrecision: 3, locale: app()->getLocale()) }}
                                                                    @if ((float) $material['shortage'] > 0)
                                                                        &middot; <span class="font-semibold text-red-600">kurang {{ \Illuminate\Support\Number::format((float) $material['shortage'], maxPrecision: 3, locale: app()->getLocale()) }}</span>
                                                                    @else
                                                                        &middot; <span class="text-emerald-600">cukup</span>
                                                                    @endif
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                @else
                                                    <p class="mt-1 text-slate-500">Material tidak dipotong; hanya barang hasil produksi yang dicatat masuk.</p>
                                                @endif
                                            </div>
                                        @endif

                                        @error("lines.$index.item_id")
                                            <p class="text-[11px] font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                        @error("lines.$index.quantity")
                                            <p class="text-[11px] font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="removeLine({{ $index }})"
                                        class="shrink-0 rounded-md p-1.5 text-slate-400 transition hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-red-300"
                                        title="Hapus barang"
                                    >
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                        <span class="sr-only">Hapus barang</span>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- Anti-Spam Honeypot Field -->
            <div class="hidden" aria-hidden="true">
                <label for="website">Website</label>
                <input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            <!-- Submit -->
            <div class="flex justify-end">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="submit"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                >
                    <span wire:loading.remove wire:target="submit" class="flex items-center gap-2">
                        Catat hasil produksi
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    </span>

                    <span wire:loading wire:target="submit" class="flex items-center gap-2">
                        <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Menyimpan...
                    </span>
                </button>
            </div>
        </form>
    @endif
</div>
