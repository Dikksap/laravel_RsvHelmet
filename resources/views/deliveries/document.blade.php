@php
    $deliveryLines = $delivery->lines->sortBy('id')->values();
@endphp

<style>
    .delivery-note-document {
        color: #111827;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 10pt;
    }

    .delivery-note-document *,
    .delivery-note-document *::before,
    .delivery-note-document *::after {
        box-sizing: border-box;
    }

    .delivery-note-paper {
        box-sizing: content-box;
        width: 178mm;
        margin: 0 auto;
        padding: 14mm 16mm;
        background: #fff;
    }

    .delivery-note-header {
        position: relative;
        padding-bottom: 2.5mm;
    }

    .delivery-note-logo {
        float: left;
        width: 13mm;
        height: 13mm;
        margin-right: 3mm;
    }

    .delivery-note-company {
        float: left;
    }

    .delivery-note-company-name {
        color: #111827;
        font-size: 11.5pt;
        font-weight: 700;
        letter-spacing: 0.03em;
    }

    .delivery-note-company-line {
        margin-top: 0.5mm;
        color: #6b7280;
        font-size: 8pt;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .delivery-note-title-wrap {
        float: right;
        text-align: right;
    }

    .delivery-note-title {
        color: #111827;
        font-size: 12pt;
        font-weight: 700;
        letter-spacing: 0.18em;
        text-transform: uppercase;
    }

    .delivery-note-number {
        margin-top: 0.5mm;
        color: #4b5563;
        font-size: 8.5pt;
    }

    .delivery-note-rule {
        clear: both;
        margin: 2mm 0 4mm;
        border-top: 1pt solid #111827;
        height: 0;
    }

    .delivery-note-meta {
        margin-bottom: 4.5mm;
    }

    .delivery-note-meta-row {
        font-size: 9.5pt;
    }

    .delivery-note-meta-row + .delivery-note-meta-row {
        margin-top: 1mm;
    }

    .delivery-note-meta-col {
        display: inline-block;
        width: 48%;
        vertical-align: top;
    }

    .delivery-note-label {
        display: inline-block;
        width: 31mm;
        color: #6b7280;
        font-size: 8.5pt;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .delivery-note-value {
        color: #111827;
        font-weight: 700;
    }

    .delivery-note-section-title {
        margin: 0 0 1.5mm;
        color: #111827;
        font-size: 8.5pt;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
    }

    .delivery-note-items {
        margin-bottom: 4mm;
    }

    .delivery-note-item {
        padding: 1.2mm 0;
        border-bottom: 0.4pt dotted #d1d5db;
        font-size: 9.5pt;
        line-height: 1.35;
        page-break-inside: avoid;
    }

    .delivery-note-item:last-child {
        border-bottom: 0;
    }

    .delivery-note-item-head {
        padding: 0 0 1.2mm;
        border-bottom: 0.6pt solid #111827;
        color: #6b7280;
        font-size: 8pt;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .delivery-note-item-head .delivery-note-col-code,
    .delivery-note-item-head .delivery-note-col-qty {
        color: #6b7280;
    }

    .delivery-note-col-no {
        float: left;
        width: 7mm;
        color: #6b7280;
    }

    .delivery-note-col-code {
        float: left;
        width: 30mm;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .delivery-note-col-name {
        float: left;
        width: 55mm;
    }

    .delivery-note-col-spec {
        display: block;
        margin-left: 92mm;
        margin-right: 30mm;
        color: #6b7280;
    }

    .delivery-note-col-qty {
        float: right;
        width: 16mm;
        font-weight: 700;
        text-align: right;
        white-space: nowrap;
    }

    .delivery-note-col-unit {
        float: right;
        width: 14mm;
        text-align: right;
    }

    .delivery-note-item-clear {
        clear: both;
        height: 0;
        font-size: 0;
        line-height: 0;
    }

    .delivery-note-empty {
        color: #6b7280;
        font-size: 9pt;
    }

    .delivery-note-note {
        margin-bottom: 4mm;
        color: #111827;
        font-size: 9.5pt;
        white-space: pre-line;
        page-break-inside: avoid;
    }

    .delivery-note-signatures {
        margin-top: 7mm;
    }

    .delivery-note-signature {
        float: left;
        width: 50%;
        text-align: center;
        font-size: 9pt;
    }

    .delivery-note-signature-title {
        color: #111827;
    }

    .delivery-note-signature-space {
        height: 16mm;
    }

    .delivery-note-signature-name {
        color: #6b7280;
        letter-spacing: 0.02em;
    }

    .delivery-note-clear {
        clear: both;
    }
</style>

<div class="delivery-note-document">
    <main class="delivery-note-paper">
        <header class="delivery-note-header">
            <img
                class="delivery-note-logo"
                src="{{ public_path('images/brand/rsv-core-system-mark-print.svg') }}"
                alt="RSV Core System"
            />
            <div class="delivery-note-company">
                <div class="delivery-note-company-name">PT. RSV MANUFACTURE INDONESIA</div>
                <div class="delivery-note-company-line">Helmet Manufacture</div>
            </div>
            <div class="delivery-note-title-wrap">
                <div class="delivery-note-title">Surat Jalan</div>
                <div class="delivery-note-number">No. {{ $delivery->code }}</div>
            </div>
        </header>

        <div class="delivery-note-rule"></div>

        <div class="delivery-note-meta">
            <div class="delivery-note-meta-row">
                <div class="delivery-note-meta-col">
                    <span class="delivery-note-label">Tanggal kirim</span>
                    <span class="delivery-note-value">{{ $delivery->delivery_date?->locale('id')->translatedFormat('d M Y') ?? '—' }}</span>
                </div>
                <div class="delivery-note-meta-col">
                    <span class="delivery-note-label">Gudang asal</span>
                    <span class="delivery-note-value">{{ $delivery->warehouse?->name ?? '—' }}</span>
                </div>
            </div>
            <div class="delivery-note-meta-row">
                <div class="delivery-note-meta-col">
                    <span class="delivery-note-label">Penerima</span>
                    <span class="delivery-note-value">{{ $delivery->recipient_name }}</span>
                </div>
                <div class="delivery-note-meta-col">
                    <span class="delivery-note-label">Jumlah</span>
                    <span class="delivery-note-value">{{ $deliveryLines->count() }} jenis barang</span>
                </div>
            </div>
        </div>

        <div class="delivery-note-section-title">Rincian barang</div>
        <div class="delivery-note-items">
            <div class="delivery-note-item delivery-note-item-head">
                <span class="delivery-note-col-unit">Satuan</span>
                <span class="delivery-note-col-qty">Jml</span>
                <span class="delivery-note-col-no">No</span>
                <span class="delivery-note-col-code">Kode</span>
                <span class="delivery-note-col-name">Nama barang</span>
                <span class="delivery-note-col-spec">Spesifikasi</span>
                <span class="delivery-note-item-clear"></span>
            </div>
            @forelse ($deliveryLines as $index => $line)
                <div class="delivery-note-item">
                    <span class="delivery-note-col-unit">{{ $line->item?->baseUom?->code ?? '—' }}</span>
                    <span class="delivery-note-col-qty">{{ $line->formattedQuantity() }}</span>
                    <span class="delivery-note-col-no">{{ $index + 1 }}.</span>
                    <span class="delivery-note-col-code">{{ $line->item?->item_code }}</span>
                    <span class="delivery-note-col-name">{{ $line->item?->item_name }}</span>
                    <span class="delivery-note-col-spec">{{ $line->note ?: $line->item?->description }}</span>
                    <span class="delivery-note-item-clear"></span>
                </div>
            @empty
                <div class="delivery-note-empty">Belum ada barang pada pengiriman ini.</div>
            @endforelse
        </div>

        @if (filled($delivery->note))
            <div class="delivery-note-section-title">Catatan</div>
            <div class="delivery-note-note">{{ $delivery->note }}</div>
        @endif

        <div class="delivery-note-signatures">
            <div class="delivery-note-signature">
                <div class="delivery-note-signature-title">Hormat Kami,</div>
                <div class="delivery-note-signature-space"></div>
                <div class="delivery-note-signature-name">(.......................................)</div>
            </div>
            <div class="delivery-note-signature">
                <div class="delivery-note-signature-title">Penerima,</div>
                <div class="delivery-note-signature-space"></div>
                <div class="delivery-note-signature-name">(.......................................)</div>
            </div>
            <div class="delivery-note-clear"></div>
        </div>
    </main>
</div>
