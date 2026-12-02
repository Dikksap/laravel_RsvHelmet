<?php

namespace App\Http\Controllers;

use App\Services\ProductionOutputReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductionOutputReportPdfController extends Controller
{
    public function __invoke(Request $request, ProductionOutputReportService $reports): Response
    {
        $report = $reports->build([
            'division_id' => $request->query('division_id'),
            'production_batch_id' => $request->query('production_batch_id'),
            'warehouse_id' => $request->query('warehouse_id'),
            'from' => $request->query('from'),
            'until' => $request->query('until'),
            'search' => $request->query('search'),
        ]);

        $report['generated_by'] = $request->user()?->name;

        return Pdf::loadView('pdf.production-output-report', $report)
            ->setPaper('a4', 'landscape')
            ->stream('Laporan-Hasil-Produksi-'.now()->format('Ymd-His').'.pdf');
    }
}
