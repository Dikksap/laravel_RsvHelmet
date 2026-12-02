<?php

namespace App\Http\Controllers;

use App\Services\StockTransactionReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StockTransactionReportPdfController extends Controller
{
    public function __invoke(Request $request, StockTransactionReportService $reports): Response
    {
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

        return Pdf::loadView('pdf.stock-transaction-report', $report)
            ->setPaper('a4', 'landscape')
            ->stream('Laporan-Transaksi-Stok-'.now()->format('Ymd-His').'.pdf');
    }
}
