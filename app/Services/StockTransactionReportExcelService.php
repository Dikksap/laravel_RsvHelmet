<?php

namespace App\Services;

use App\Models\InventoryMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Menulis laporan transaksi stok ke berkas Excel dengan susunan bagian yang
 * sama seperti laporan PDF: identitas laporan, rekap per jenis transaksi,
 * rekap per gudang, lalu rincian transaksi stok.
 */
class StockTransactionReportExcelService
{
    private const QUANTITY_FORMAT = '#,##0.###';

    private const COUNT_FORMAT = '#,##0';

    private const DATE_FORMAT = 'dd/mm/yyyy hh:mm';

    private const MUTED_COLOR = '6B7280';

    private const HEADER_FILL_COLOR = 'F3F4F6';

    private Style $titleStyle;

    private Style $mutedStyle;

    private Style $metaLabelStyle;

    private Style $metaValueStyle;

    private Style $sectionStyle;

    private Style $headerStyle;

    private Style $dateStyle;

    private Style $boldStyle;

    private Style $wrapStyle;

    private Style $quantityStyle;

    private Style $quantityBoldStyle;

    private Style $countStyle;

    private Style $countBoldStyle;

    public function __construct()
    {
        $this->titleStyle = (new Style)
            ->setFontBold()
            ->setFontSize(12);

        $this->mutedStyle = (new Style)
            ->setFontSize(9)
            ->setFontColor(self::MUTED_COLOR);

        $this->metaLabelStyle = (new Style)
            ->setFontBold()
            ->setFontSize(8)
            ->setFontColor(self::MUTED_COLOR);

        $this->metaValueStyle = (new Style)
            ->setFontBold();

        $this->sectionStyle = (new Style)
            ->setFontBold()
            ->setFontColor(self::MUTED_COLOR);

        $this->headerStyle = (new Style)
            ->setFontBold()
            ->setFontSize(8)
            ->setFontColor(self::MUTED_COLOR)
            ->setBackgroundColor(self::HEADER_FILL_COLOR);

        $this->dateStyle = (new Style)
            ->setFormat(self::DATE_FORMAT);

        $this->boldStyle = (new Style)
            ->setFontBold();

        $this->wrapStyle = (new Style)
            ->setShouldWrapText();

        $this->quantityStyle = (new Style)
            ->setFormat(self::QUANTITY_FORMAT)
            ->setCellAlignment(CellAlignment::RIGHT);

        $this->quantityBoldStyle = (new Style)
            ->setFontBold()
            ->setFormat(self::QUANTITY_FORMAT)
            ->setCellAlignment(CellAlignment::RIGHT);

        $this->countStyle = (new Style)
            ->setFontColor(self::MUTED_COLOR)
            ->setFormat(self::COUNT_FORMAT)
            ->setCellAlignment(CellAlignment::RIGHT);

        $this->countBoldStyle = (new Style)
            ->setFontBold()
            ->setFormat(self::COUNT_FORMAT)
            ->setCellAlignment(CellAlignment::RIGHT);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function write(array $report, string $filePath = 'php://output'): void
    {
        $writer = new Writer;
        $writer->openToFile($filePath);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Laporan Transaksi Stok');
        $sheet->setColumnWidth(5, 1);
        $sheet->setColumnWidth(18, 2);
        $sheet->setColumnWidth(22, 3);
        $sheet->setColumnWidth(14, 4);
        $sheet->setColumnWidth(14, 5);
        $sheet->setColumnWidth(32, 6);
        $sheet->setColumnWidth(24, 7);
        $sheet->setColumnWidth(12, 8);
        $sheet->setColumnWidth(12, 9);
        $sheet->setColumnWidth(10, 10);
        $sheet->setColumnWidth(20, 11);

        foreach ($this->rows($report) as $row) {
            $writer->addRow($row);
        }

        $writer->close();
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<int, Row>
     */
    private function rows(array $report): array
    {
        $filters = $report['filters'];

        $rows = [
            Row::fromValues(['PT. RSV MANUFACTURE INDONESIA'], $this->titleStyle),
            Row::fromValues(['HELMET MANUFACTURE'], $this->mutedStyle),
            Row::fromValues(),
            Row::fromValues(['LAPORAN TRANSAKSI STOK'], $this->titleStyle),
            Row::fromValues(['Periode '.$report['period']], $this->mutedStyle),
            Row::fromValues(),
            $this->metaRow('Divisi', $filters['division'] ?? 'Semua divisi'),
            $this->metaRow('Jenis transaksi', $filters['type'] ?? 'Semua jenis'),
            $this->metaRow('Gudang', $filters['warehouse'] ?? 'Semua gudang'),
            $this->metaRow('Barang', $filters['item'] ?? 'Semua barang'),
            $this->metaRow('Vendor', $filters['vendor'] ?? 'Semua vendor'),
            $this->metaRow('Batch produksi', $filters['batch'] ?? 'Semua batch'),
            $this->metaRow('Jumlah catatan', $report['movement_count'], $this->countBoldStyle),
        ];

        if (filled($filters['search'])) {
            $rows[] = $this->metaRow('Pencarian', $filters['search']);
        }

        $rows[] = Row::fromValues();

        if ($report['movement_count'] === 0) {
            $rows[] = Row::fromValues(
                ['Tidak ada transaksi stok yang sesuai dengan filter laporan ini.'],
                $this->mutedStyle,
            );

            return $rows;
        }

        return [
            ...$rows,
            ...$this->typeSection($report),
            ...$this->warehouseSection($report),
            ...$this->detailSection($report),
            Row::fromValues(),
            Row::fromValues([$this->footerText($report)], $this->mutedStyle),
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<int, Row>
     */
    private function typeSection(array $report): array
    {
        $rows = [
            Row::fromValues(['REKAP PER JENIS TRANSAKSI'], $this->sectionStyle),
            $this->headerRow(['Jenis transaksi', 'Catatan', 'Masuk', 'Keluar']),
        ];

        foreach ($report['types'] as $summary) {
            $rows[] = new Row([
                Cell::fromValue($summary['label'], $this->boldStyle),
                Cell::fromValue($summary['movements'], $this->countStyle),
                Cell::fromValue($summary['incoming'] > 0 ? $summary['incoming'] : null, $this->quantityStyle),
                Cell::fromValue($summary['outgoing'] > 0 ? $summary['outgoing'] : null, $this->quantityStyle),
            ]);
        }

        $rows[] = new Row([
            Cell::fromValue('Total seluruh transaksi', $this->boldStyle),
            Cell::fromValue(null),
            Cell::fromValue($report['total_incoming'], $this->quantityBoldStyle),
            Cell::fromValue($report['total_outgoing'], $this->quantityBoldStyle),
        ]);

        $rows[] = Row::fromValues();

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<int, Row>
     */
    private function warehouseSection(array $report): array
    {
        $rows = [
            Row::fromValues(['REKAP PER GUDANG'], $this->sectionStyle),
            $this->headerRow(['Gudang', 'Catatan', 'Masuk', 'Keluar']),
        ];

        foreach ($report['warehouses'] as $summary) {
            $rows[] = new Row([
                Cell::fromValue($summary['warehouse'], $this->boldStyle),
                Cell::fromValue($summary['movements'], $this->countStyle),
                Cell::fromValue($summary['incoming'] > 0 ? $summary['incoming'] : null, $this->quantityStyle),
                Cell::fromValue($summary['outgoing'] > 0 ? $summary['outgoing'] : null, $this->quantityStyle),
            ]);
        }

        $rows[] = Row::fromValues();

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<int, Row>
     */
    private function detailSection(array $report): array
    {
        $rows = [
            Row::fromValues(['RINCIAN TRANSAKSI STOK'], $this->sectionStyle),
            $this->headerRow([
                'No',
                'Waktu',
                'Jenis',
                'Divisi',
                'Kode',
                'Barang',
                'Gudang',
                'Masuk',
                'Keluar',
                'Satuan',
                'Referensi',
            ]),
        ];

        /** @var InventoryMovement $movement */
        foreach ($report['movements']->values() as $index => $movement) {
            $incoming = $movement->isIncoming();

            $rows[] = new Row([
                Cell::fromValue($index + 1, $this->countStyle),
                Cell::fromValue($movement->occurred_at ? Carbon::parse($movement->occurred_at) : null, $this->dateStyle),
                Cell::fromValue($movement->type_label),
                Cell::fromValue($movement->item?->division?->name ?? '—'),
                Cell::fromValue($movement->item?->item_code ?? '—', $this->boldStyle),
                Cell::fromValue($movement->item?->item_name ?? '—', $this->wrapStyle),
                Cell::fromValue($movement->warehouse?->name ?? '—', $this->wrapStyle),
                Cell::fromValue($incoming ? (float) $movement->quantity : null, $this->quantityStyle),
                Cell::fromValue($incoming ? null : (float) $movement->quantity, $this->quantityStyle),
                Cell::fromValue($movement->item?->baseUom?->code ?? '—'),
                Cell::fromValue($movement->reference ?? '—'),
            ]);
        }

        $rows[] = Row::fromValues();

        return $rows;
    }

    private function metaRow(string $label, string|int|float|null $value, ?Style $valueStyle = null): Row
    {
        return new Row([
            Cell::fromValue($label, $this->metaLabelStyle),
            Cell::fromValue($value, $valueStyle ?? $this->metaValueStyle),
        ]);
    }

    /**
     * @param  array<int, string>  $labels
     */
    private function headerRow(array $labels): Row
    {
        return new Row(array_map(
            fn (string $label): Cell => Cell::fromValue($label, $this->headerStyle),
            $labels,
        ));
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function footerText(array $report): string
    {
        $text = 'Dicetak '.$report['generated_at']->locale('id')->translatedFormat('d F Y H:i');

        if (filled($report['generated_by'] ?? null)) {
            $text .= ' oleh '.$report['generated_by'];
        }

        return $text.' · '
            .Number::format($report['movement_count'], locale: app()->getLocale())
            .' catatan transaksi stok';
    }
}
