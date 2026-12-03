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
        <title>Laporan Hasil Produksi</title>
        <style>
            @page {
                size: A4 landscape;
                margin: 12mm 16mm;
            }

            body {
                margin: 0;
            }

            .production-report-document {
                color: #111827;
                font-family: Arial, Helvetica, sans-serif;
                font-size: 9.5pt;
            }

            .production-report-document *,
            .production-report-document *::before,
            .production-report-document *::after {
                box-sizing: border-box;
            }

            .production-report-table {
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
            }

            .production-report-paper {
                width: 265mm;
                margin: 0;
                padding: 0;
                background: #fff;
            }

            .production-report-header {
                position: relative;
                padding-bottom: 2.5mm;
            }

            .production-report-logo {
                float: left;
                width: 13mm;
                height: 13mm;
                margin-right: 3mm;
            }

            .production-report-company {
                float: left;
            }

            .production-report-company-name {
                color: #111827;
                font-size: 11.5pt;
                font-weight: 700;
                letter-spacing: 0.03em;
            }

            .production-report-company-line {
                margin-top: 0.5mm;
                color: #6b7280;
                font-size: 8pt;
                letter-spacing: 0.06em;
                text-transform: uppercase;
            }

            .production-report-title-wrap {
                float: right;
                text-align: right;
            }

            .production-report-title {
                color: #111827;
                font-size: 12pt;
                font-weight: 700;
                letter-spacing: 0.16em;
                text-transform: uppercase;
            }

            .production-report-subtitle {
                margin-top: 0.5mm;
                color: #4b5563;
                font-size: 8.5pt;
            }

            .production-report-rule {
                clear: both;
                height: 0;
                margin: 2mm 0 4mm;
                border-top: 1pt solid #111827;
            }

            .production-report-meta {
                margin-bottom: 4.5mm;
            }

            .production-report-meta-item {
                display: inline-block;
                width: 86mm;
                margin-bottom: 1.5mm;
                vertical-align: top;
            }

            .production-report-label {
                display: block;
                color: #6b7280;
                font-size: 7.6pt;
                letter-spacing: 0.05em;
                text-transform: uppercase;
            }

            .production-report-value {
                display: block;
                margin-top: 0.4mm;
                color: #111827;
                font-size: 9.5pt;
                font-weight: 700;
            }

            .production-report-section-title {
                margin: 0 0 1.5mm;
                color: #111827;
                font-size: 8.5pt;
                font-weight: 700;
                letter-spacing: 0.1em;
                text-transform: uppercase;
            }

            .production-report-section {
                margin-bottom: 5mm;
            }

            .production-report-table {
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
            }

            .production-report-table th,
            .production-report-table td {
                padding: 1.1mm 2mm 1.1mm 0;
                border-bottom: 0.4pt dotted #d1d5db;
                font-size: 8.8pt;
                font-weight: 400;
                line-height: 1.3;
                text-align: left;
                vertical-align: top;
                overflow-wrap: anywhere;
            }

            .production-report-table th:first-child,
            .production-report-table td:first-child {
                padding-left: 0;
            }

            .production-report-table th:last-child,
            .production-report-table td:last-child {
                padding-right: 0;
            }

            .production-report-table thead th {
                padding-top: 0;
                padding-bottom: 1.2mm;
                border-bottom: 0.6pt solid #111827;
                color: #6b7280;
                font-size: 7.6pt;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
            }

            .production-report-table tbody tr {
                page-break-inside: avoid;
            }

            .production-report-table .is-number {
                text-align: right;
                white-space: nowrap;
            }

            .production-report-table .is-bold {
                font-weight: 700;
            }

            .production-report-table .is-muted {
                color: #6b7280;
            }

            .production-report-total {
                margin-top: 1.5mm;
                padding-top: 1.5mm;
                border-top: 0.6pt solid #111827;
                font-size: 9.5pt;
                font-weight: 700;
            }

            .production-report-total-quantity {
                float: right;
            }

            .production-report-empty {
                color: #6b7280;
                font-size: 9pt;
            }

            .production-report-footer {
                margin-top: 6mm;
                padding-top: 1.5mm;
                border-top: 0.4pt solid #d1d5db;
                color: #6b7280;
                font-size: 8pt;
            }
        </style>
    </head>
    <body>
        <div class="production-report-document">
            <main class="production-report-paper">
                <header class="production-report-header">
                    <img
                        class="production-report-logo"
                        src="{{ public_path('images/brand/rsv-core-system-mark-print.svg') }}"
                        alt="RSV Core System"
                    />
                    <div class="production-report-company">
                        <div class="production-report-company-name">PT. RSV MANUFACTURE INDONESIA</div>
                        <div class="production-report-company-line">Helmet Manufacture</div>
                    </div>
                    <div class="production-report-title-wrap">
                        <div class="production-report-title">Laporan Hasil Produksi</div>
                        <div class="production-report-subtitle">Periode {{ $period }}</div>
                    </div>
                </header>

                <div class="production-report-rule"></div>

                <div class="production-report-meta">
                    <div class="production-report-meta-item">
                        <span class="production-report-label">Dibuat oleh</span>
                        <span class="production-report-value">{{ $filters['division'] ?? 'Semua divisi' }}</span>
                    </div>
                    <div class="production-report-meta-item">
                        <span class="production-report-label">Batch produksi</span>
                        <span class="production-report-value">{{ $filters['batch'] ?? 'Semua batch' }}</span>
                    </div>
                    <div class="production-report-meta-item">
                        <span class="production-report-label">Gudang hasil</span>
                        <span class="production-report-value">{{ $filters['warehouse'] ?? 'Semua gudang' }}</span>
                    </div>
                    <div class="production-report-meta-item">
                        <span class="production-report-label">Jumlah catatan</span>
                        <span class="production-report-value">{{ Number::format($movement_count, locale: app()->getLocale()) }}</span>
                    </div>
                    @if (filled($filters['search']))
                        <div class="production-report-meta-item">
                            <span class="production-report-label">Pencarian</span>
                            <span class="production-report-value">{{ $filters['search'] }}</span>
                        </div>
                    @endif
                </div>

                @if ($movement_count === 0)
                    <div class="production-report-empty">
                        Tidak ada hasil produksi yang sesuai dengan filter laporan ini.
                    </div>
                @else
                    <section class="production-report-section">
                        <div class="production-report-section-title">Rekap per divisi</div>

                        <table class="production-report-table">
                            <thead>
                                <tr>
                                    <th style="width: 58.5%">Divisi</th>
                                    <th style="width: 26.4%">Catatan</th>
                                    <th class="is-number" style="width: 15.1%">Total hasil</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($divisions as $summary)
                                    <tr>
                                        <td class="is-bold">{{ $summary['division'] }}</td>
                                        <td class="is-muted">{{ Number::format($summary['movements'], locale: app()->getLocale()) }} catatan</td>
                                        <td class="is-number">{{ $formatQuantity($summary['quantity']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="production-report-total">
                            <span class="production-report-total-quantity">{{ $formatQuantity($total_quantity) }}</span>
                            Total seluruh divisi
                        </div>
                    </section>

                    <section class="production-report-section">
                        <div class="production-report-section-title">Grand total per barang</div>

                        <table class="production-report-table">
                            <thead>
                                <tr>
                                    <th style="width: 4%">No</th>
                                    <th style="width: 13%">Kode</th>
                                    <th style="width: 40%">Barang</th>
                                    <th style="width: 7%">Satuan</th>
                                    <th style="width: 18%">Catatan</th>
                                    <th class="is-number" style="width: 18%">Grand total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $index => $summary)
                                    <tr>
                                        <td class="is-muted">{{ $index + 1 }}.</td>
                                        <td class="is-bold">{{ $summary['item_code'] }}</td>
                                        <td>{{ $summary['item_name'] }}</td>
                                        <td>{{ $summary['uom'] ?? '—' }}</td>
                                        <td class="is-muted">{{ Number::format($summary['movements'], locale: app()->getLocale()) }} catatan</td>
                                        <td class="is-number is-bold">{{ $formatQuantity($summary['quantity']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </section>

                    <section class="production-report-section">
                        <div class="production-report-section-title">Rincian hasil produksi</div>

                        <table class="production-report-table">
                            <thead>
                                <tr>
                                    <th style="width: 4%">No</th>
                                    <th style="width: 11%">Waktu</th>
                                    <th style="width: 10%">Dibuat oleh</th>
                                    <th style="width: 10%">Batch</th>
                                    <th style="width: 10.5%">Kode</th>
                                    <th style="width: 23.5%">Barang</th>
                                    <th class="is-number" style="width: 7%">Hasil</th>
                                    <th style="width: 5.6%">Satuan</th>
                                    <th style="width: 18.4%">Gudang hasil</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($movements as $index => $movement)
                                    <tr>
                                        <td class="is-muted">{{ $index + 1 }}.</td>
                                        <td>{{ $movement->occurred_at?->locale('id')->translatedFormat('d M Y H:i') ?? '—' }}</td>
                                        <td>{{ $movement->division?->name ?? '—' }}</td>
                                        <td>{{ $movement->productionBatch?->batch_code ?? '—' }}</td>
                                        <td class="is-bold">{{ $movement->item?->item_code ?? '—' }}</td>
                                        <td>{{ $movement->item?->item_name ?? '—' }}</td>
                                        <td class="is-number">{{ $formatQuantity((float) $movement->quantity) }}</td>
                                        <td>{{ $movement->item?->baseUom?->code ?? '—' }}</td>
                                        <td>{{ $movement->warehouse?->name ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </section>
                @endif

                <div class="production-report-footer">
                    Dicetak {{ $generated_at->locale('id')->translatedFormat('d F Y H:i') }}
                    @if (filled($generated_by ?? null))
                        oleh {{ $generated_by }}
                    @endif
                    · {{ Number::format($movement_count, locale: app()->getLocale()) }} catatan hasil produksi
                </div>
            </main>
        </div>
    </body>
</html>
