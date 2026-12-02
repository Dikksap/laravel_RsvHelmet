<?php

namespace App\Http\Controllers;

use App\Services\ProductionOutputReportExcelService;
use App\Services\ProductionOutputReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductionOutputReportExcelController extends Controller
{
    public function __invoke(
        Request $request,
        ProductionOutputReportService $reports,
        ProductionOutputReportExcelService $excel,
    ): StreamedResponse {
        $report = $reports->build([
            'division_id' => $request->query('division_id'),
            'production_batch_id' => $request->query('production_batch_id'),
            'warehouse_id' => $request->query('warehouse_id'),
            'from' => $request->query('from'),
            'until' => $request->query('until'),
            'search' => $request->query('search'),
        ]);

        $report['generated_by'] = $request->user()?->name;

        return response()->streamDownload(
            fn () => $excel->write($report),
            'Laporan-Hasil-Produksi-'.now()->format('Ymd-His').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }
}
