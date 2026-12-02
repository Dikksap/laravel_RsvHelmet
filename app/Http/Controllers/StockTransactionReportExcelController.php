<?php

namespace App\Http\Controllers;

use App\Services\StockTransactionReportExcelService;
use App\Services\StockTransactionReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockTransactionReportExcelController extends Controller
{
    public function __invoke(
        Request $request,
        StockTransactionReportService $reports,
        StockTransactionReportExcelService $excel,
    ): StreamedResponse {
        $report = $reports->build([
            'division_id' => $request->query('division_id'),
            'type' => $request->query('type'),
            'warehouse_id' => $request->query('warehouse_id'),
            'item_id' => $request->query('item_id'),
            'vendor_id' => $request->query('vendor_id'),
            'production_batch_id' => $request->query('production_batch_id'),
            'from' => $request->query('from'),
            'until' => $request->query('until'),
            'search' => $request->query('search'),
        ]);

        $report['generated_by'] = $request->user()?->name;

        return response()->streamDownload(
            fn () => $excel->write($report),
            'Laporan-Transaksi-Stok-'.now()->format('Ymd-His').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }
}
