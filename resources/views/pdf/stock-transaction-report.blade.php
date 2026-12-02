@use('Illuminate\Support\Number')

@php
    $formatQuantity = fn (float|int|null $quantity): string => Number::format(
        (float) $quantity,
        maxPrecision: 3,
        locale: app()->getLocale(),
    );
@endphp

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <title>Laporan Transaksi Stok</title>
        <style>
            @page {
                size: A4 landscape;
                margin: 12mm 16mm;
            }

            body {
                margin: 0;
            }

            .stock-report-document {
                color: #111827;
                font-family: Arial, Helvetica, sans-serif;
                font-size: 9.5pt;
            }

            .stock-report-document *,
            .stock-report-document *::before,
            .stock-report-document *::after {
                box-sizing: border-box;
            }

            .stock-report-paper {
                width: 265mm;
                margin: 0;
                padding: 0;
                background: #fff;
            }

            .stock-report-header {
                position: relative;
                padding-bottom: 2.5mm;
            }

            .stock-report-logo {
                float: left;
                width: 13mm;
                height: 13mm;
                margin-right: 3mm;
            }

            .stock-report-company {
                float: left;
            }

            .stock-report-company-name {
                color: #111827;
                font-size: 11.5pt;
                font-weight: 700;
                letter-spacing: 0.03em;
            }

            .stock-report-company-line {
                margin-top: 0.5mm;
                color: #6b7280;
                font-size: 8pt;
                letter-spacing: 0.06em;
                text-transform: uppercase;
            }

            .stock-report-title-wrap {
                float: right;
                text-align: right;
            }

            .stock-report-title {
                color: #111827;
                font-size: 12pt;
                font-weight: 700;
                letter-spacing: 0.16em;
                text-transform: uppercase;
            }

            .stock-report-subtitle {
                margin-top: 0.5mm;
                color: #4b5563;
                font-size: 8.5pt;
            }

            .stock-report-rule {
                clear: both;
                height: 0;
                margin: 2mm 0 4mm;
                border-top: 1pt solid #111827;
            }

            .stock-report-meta {
                margin-bottom: 4.5mm;
            }

            .stock-report-meta-item {
                display: inline-block;
                width: 86mm;
                margin-bottom: 1.5mm;
                vertical-align: top;
            }

            .stock-report-label {
                display: block;
                color: #6b7280;
                font-size: 7.6pt;
                letter-spacing: 0.05em;
                text-transform: uppercase;
            }

            .stock-report-value {
                display: block;
                margin-top: 0.4mm;
                color: #111827;
                font-size: 9.5pt;
                font-weight: 700;
            }

            .stock-report-section-title {
                margin: 0 0 1.5mm;
                color: #111827;
                font-size: 8.5pt;
                font-weight: 700;
                letter-spacing: 0.1em;
                text-transform: uppercase;
            }

            .stock-report-section {
                margin-bottom: 5mm;
            }

            .stock-report-table {
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
            }

            .stock-report-table th,
            .stock-report-table td {
                padding: 1.1mm 2mm 1.1mm 0;
                border-bottom: 0.4pt dotted #d1d5db;
                font-size: 8.8pt;
                font-weight: 400;
                line-height: 1.3;
                text-align: left;
                vertical-align: top;
                overflow-wrap: anywhere;
            }

            .stock-report-table th:first-child,
            .stock-report-table td:first-child {
                padding-left: 0;
            }

            .stock-report-table th:last-child,
            .stock-report-table td:last-child {
                padding-right: 0;
            }

            .stock-report-table thead th {
                padding-top: 0;
                padding-bottom: 1.2mm;
                border-bottom: 0.6pt solid #111827;
                color: #6b7280;
                font-size: 7.6pt;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
            }

            .stock-report-table tbody tr {
                page-break-inside: avoid;
            }

            .stock-report-table .is-number {
                text-align: right;
                white-space: nowrap;
            }

            .stock-report-table .is-bold {
                font-weight: 700;
            }

            .stock-report-table .is-muted {
                color: #6b7280;
            }

            .stock-report-table .is-incoming {
                color: #15803d;
            }

            .stock-report-table .is-outgoing {
                color: #b91c1c;
            }

            .stock-report-total {
                margin-top: 1.5mm;
                padding-top: 1.5mm;
                border-top: 0.6pt solid #111827;
                font-size: 9.5pt;
                font-weight: 700;
            }

            .stock-report-total-quantity {
                float: right;
            }

            .stock-report-empty {
                color: #6b7280;
                font-size: 9pt;
            }

            .stock-report-footer {
                margin-top: 6mm;
                padding-top: 1.5mm;
                border-top: 0.4pt solid #d1d5db;
                color: #6b7280;
                font-size: 8pt;
            }
        </style>
    </head>
    <body>
        <div class="stock-report-document">
            <main class="stock-report-paper">
                <header class="stock-report-header">
                    <img
                        class="stock-report-logo"
                        src="{{ public_path('images/brand/rsv-core-system-mark-print.svg') }}"
                        alt="RSV Core System"
                    />
                    <div class="stock-report-company">
                        <div class="stock-report-company-name">PT. RSV MANUFACTURE INDONESIA</div>
                        <div class="stock-report-company-line">Helmet Manufacture</div>
                    </div>
                    <div class="stock-report-title-wrap">
                        <div class="stock-report-title">Laporan Transaksi Stok</div>
                        <div class="stock-report-subtitle">Periode {{ $period }}</div>
                    </div>
                </header>

                <div class="stock-report-rule"></div>

                <div class="stock-report-meta">
                    <div class="stock-report-meta-item">
                        <span class="stock-report-label">Divisi</span>
                        <span class="stock-report-value">{{ $filters['division'] ?? 'Semua divisi' }}</span>
                    </div>
                    <div class="stock-report-meta-item">
                        <span class="stock-report-label">Jenis transaksi</span>
                        <span class="stock-report-value">{{ $filters['type'] ?? 'Semua jenis' }}</span>
                    </div>
                    <div class="stock-report-meta-item">
                        <span class="stock-report-label">Gudang</span>
                        <span class="stock-report-value">{{ $filters['warehouse'] ?? 'Semua gudang' }}</span>
                    </div>
                    <div class="stock-report-meta-item">
                        <span class="stock-report-label">Barang</span>
                        <span class="stock-report-value">{{ $filters['item'] ?? 'Semua barang' }}</span>
                    </div>
                    <div class="stock-report-meta-item">
                        <span class="stock-report-label">Vendor</span>
                        <span class="stock-report-value">{{ $filters['vendor'] ?? 'Semua vendor' }}</span>
                    </div>
                    <div class="stock-report-meta-item">
                        <span class="stock-report-label">Batch produksi</span>
                        <span class="stock-report-value">{{ $filters['batch'] ?? 'Semua batch' }}</span>
                    </div>
                    <div class="stock-report-meta-item">
                        <span class="stock-report-label">Jumlah catatan</span>
                        <span class="stock-report-value">{{ Number::format($movement_count, locale: app()->getLocale()) }}</span>
                    </div>
                    @if (filled($filters['search']))
                        <div class="stock-report-meta-item">
                            <span class="stock-report-label">Pencarian</span>
                            <span class="stock-report-value">{{ $filters['search'] }}</span>
                        </div>
                    @endif
                </div>

                @if ($movement_count === 0)
                    <div class="stock-report-empty">
                        Tidak ada transaksi stok yang sesuai dengan filter laporan ini.
                    </div>
                @else
                    <section class="stock-report-section">
                        <div class="stock-report-section-title">Rekap per jenis transaksi</div>

                        <table class="stock-report-table">
                            <thead>
                                <tr>
                                    <th style="width: 58.5%">Jenis transaksi</th>
                                    <th style="width: 15%">Catatan</th>
                                    <th class="is-number" style="width: 13.25%">Masuk</th>
                                    <th class="is-number" style="width: 13.25%">Keluar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($types as $summary)
                                    <tr>
                                        <td class="is-bold">{{ $summary['label'] }}</td>
                                        <td class="is-muted">{{ Number::format($summary['movements'], locale: app()->getLocale()) }} catatan</td>
                                        <td class="is-number is-incoming">{{ $summary['incoming'] > 0 ? $formatQuantity($summary['incoming']) : '—' }}</td>
                                        <td class="is-number is-outgoing">{{ $summary['outgoing'] > 0 ? $formatQuantity($summary['outgoing']) : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </section>

                    <section class="stock-report-section">
                        <div class="stock-report-section-title">Rekap per gudang</div>

                        <table class="stock-report-table">
                            <thead>
                                <tr>
                                    <th style="width: 58.5%">Gudang</th>
                                    <th style="width: 15%">Catatan</th>
                                    <th class="is-number" style="width: 13.25%">Masuk</th>
                                    <th class="is-number" style="width: 13.25%">Keluar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($warehouses as $summary)
                                    <tr>
                                        <td class="is-bold">{{ $summary['warehouse'] }}</td>
                                        <td class="is-muted">{{ Number::format($summary['movements'], locale: app()->getLocale()) }} catatan</td>
                                        <td class="is-number is-incoming">{{ $summary['incoming'] > 0 ? $formatQuantity($summary['incoming']) : '—' }}</td>
                                        <td class="is-number is-outgoing">{{ $summary['outgoing'] > 0 ? $formatQuantity($summary['outgoing']) : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </section>

                    <section class="stock-report-section">
                        <div class="stock-report-section-title">Rincian transaksi stok</div>

                        <table class="stock-report-table">
                            <thead>
                                <tr>
                                    <th style="width: 3.5%">No</th>
                                    <th style="width: 9.5%">Waktu</th>
                                    <th style="width: 12%">Jenis</th>
                                    <th style="width: 9%">Divisi</th>
                                    <th style="width: 10%">Kode</th>
                                    <th style="width: 20%">Barang</th>
                                    <th style="width: 12%">Gudang</th>
                                    <th class="is-number" style="width: 7%">Masuk</th>
                                    <th class="is-number" style="width: 7%">Keluar</th>
                                    <th style="width: 4%">Satuan</th>
                                    <th style="width: 6%">Referensi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($movements as $index => $movement)
                                    <tr>
                                        <td class="is-muted">{{ $index + 1 }}.</td>
                                        <td>{{ $movement->occurred_at?->locale('id')->translatedFormat('d M Y H:i') ?? '—' }}</td>
                                        <td>{{ $movement->type_label }}</td>
                                        <td>{{ $movement->item?->division?->name ?? '—' }}</td>
                                        <td class="is-bold">{{ $movement->item?->item_code ?? '—' }}</td>
                                        <td>{{ $movement->item?->item_name ?? '—' }}</td>
                                        <td>{{ $movement->warehouse?->name ?? '—' }}</td>
                                        <td class="is-number is-incoming">{{ $movement->isIncoming() ? $formatQuantity((float) $movement->quantity) : '—' }}</td>
                                        <td class="is-number is-outgoing">{{ $movement->isIncoming() ? '—' : $formatQuantity((float) $movement->quantity) }}</td>
                                        <td>{{ $movement->item?->baseUom?->code ?? '—' }}</td>
                                        <td>{{ $movement->reference ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="stock-report-total">
                            <span class="stock-report-total-quantity">
                                Masuk {{ $formatQuantity($total_incoming) }} · Keluar {{ $formatQuantity($total_outgoing) }}
                            </span>
                            Total seluruh transaksi
                        </div>
                    </section>
                @endif

                <div class="stock-report-footer">
                    Dicetak {{ $generated_at->locale('id')->translatedFormat('d F Y H:i') }}
                    @if (filled($generated_by ?? null))
                        oleh {{ $generated_by }}
                    @endif
                    · {{ Number::format($movement_count, locale: app()->getLocale()) }} catatan transaksi stok
                </div>
            </main>
        </div>
    </body>
</html>
