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
 * Menulis laporan hasil produksi ke berkas Excel dengan susunan bagian yang
 * sama seperti laporan PDF: identitas laporan, rekap per divisi, grand total
 * per barang, lalu rincian hasil produksi.
 */
class ProductionOutputReportExcelService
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
        $sheet->setName('Laporan Hasil Produksi');
        $sheet->setColumnWidth(14, 1);
        $sheet->setColumnWidth(20, 2);
        $sheet->setColumnWidth(30, 3);
        $sheet->setColumnWidth(18, 4);
        $sheet->setColumnWidth(18, 5);
        $sheet->setColumnWidth(28, 6);
        $sheet->setColumnWidth(12, 7);
        $sheet->setColumnWidth(10, 8);
        $sheet->setColumnWidth(26, 9);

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
            Row::fromValues(['LAPORAN HASIL PRODUKSI'], $this->titleStyle),
            Row::fromValues(['Periode '.$report['period']], $this->mutedStyle),
            Row::fromValues(),
            $this->metaRow('Dibuat oleh', $filters['division'] ?? 'Semua divisi'),
            $this->metaRow('Batch produksi', $filters['batch'] ?? 'Semua batch'),
            $this->metaRow('Gudang hasil', $filters['warehouse'] ?? 'Semua gudang'),
            $this->metaRow('Jumlah catatan', $report['movement_count'], $this->countBoldStyle),
        ];

        if (filled($filters['search'])) {
            $rows[] = $this->metaRow('Pencarian', $filters['search']);
        }

        $rows[] = Row::fromValues();

        if ($report['movement_count'] === 0) {
            $rows[] = Row::fromValues(
                ['Tidak ada hasil produksi yang sesuai dengan filter laporan ini.'],
                $this->mutedStyle,
            );

            return $rows;
        }

        return [
            ...$rows,
            ...$this->divisionSection($report),
            ...$this->itemSection($report),
            ...$this->detailSection($report),
            Row::fromValues(),
            Row::fromValues([$this->footerText($report)], $this->mutedStyle),
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<int, Row>
     */
    private function divisionSection(array $report): array
    {
        $rows = [
            Row::fromValues(['REKAP PER DIVISI'], $this->sectionStyle),
            $this->headerRow(['Divisi', 'Catatan', 'Total hasil']),
        ];

        foreach ($report['divisions'] as $summary) {
            $rows[] = new Row([
                Cell::fromValue($summary['division'], $this->boldStyle),
                Cell::fromValue($summary['movements'], $this->countStyle),
                Cell::fromValue($summary['quantity'], $this->quantityStyle),
            ]);
        }

        $rows[] = new Row([
            Cell::fromValue('Total seluruh divisi', $this->boldStyle),
            Cell::fromValue(null),
            Cell::fromValue($report['total_quantity'], $this->quantityBoldStyle),
        ]);

        $rows[] = Row::fromValues();

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<int, Row>
     */
    private function itemSection(array $report): array
    {
        $rows = [
            Row::fromValues(['GRAND TOTAL PER BARANG'], $this->sectionStyle),
            $this->headerRow(['No', 'Kode', 'Barang', 'Satuan', 'Catatan', 'Grand total']),
        ];

        foreach ($report['items'] as $index => $summary) {
            $rows[] = new Row([
                Cell::fromValue($index + 1, $this->countStyle),
                Cell::fromValue($summary['item_code'], $this->boldStyle),
                Cell::fromValue($summary['item_name'], $this->wrapStyle),
                Cell::fromValue($summary['uom'] ?? '—'),
                Cell::fromValue($summary['movements'], $this->countStyle),
                Cell::fromValue($summary['quantity'], $this->quantityBoldStyle),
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
            Row::fromValues(['RINCIAN HASIL PRODUKSI'], $this->sectionStyle),
            $this->headerRow([
                'No',
                'Waktu',
                'Dibuat oleh',
                'Batch',
                'Kode',
                'Barang',
                'Hasil',
                'Satuan',
                'Gudang hasil',
            ]),
        ];

        /** @var InventoryMovement $movement */
        foreach ($report['movements']->values() as $index => $movement) {
            $rows[] = new Row([
                Cell::fromValue($index + 1, $this->countStyle),
                Cell::fromValue($movement->occurred_at ? Carbon::parse($movement->occurred_at) : null, $this->dateStyle),
                Cell::fromValue($movement->division?->name ?? '—'),
                Cell::fromValue($movement->productionBatch?->batch_code ?? '—'),
                Cell::fromValue($movement->item?->item_code ?? '—', $this->boldStyle),
                Cell::fromValue($movement->item?->item_name ?? '—', $this->wrapStyle),
                Cell::fromValue((float) $movement->quantity, $this->quantityStyle),
                Cell::fromValue($movement->item?->baseUom?->code ?? '—'),
                Cell::fromValue($movement->warehouse?->name ?? '—', $this->wrapStyle),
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
            .' catatan hasil produksi';
    }
}
