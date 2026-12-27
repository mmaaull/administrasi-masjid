<?php

namespace App\Http\Controllers;

use App\Exports\ReportSpreadsheet;
use App\Services\ExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function report(Request $request, ExportService $service, string $mode, string $format)
    {
        abort_unless(in_array($format, ['preview', 'xlsx', 'pdf', 'print'], true), 404);
        $data = $service->report($mode, $request->query());

        return $this->respond($data, $format, $service);
    }

    public function history(Request $request, ExportService $service, string $format)
    {
        abort_unless(in_array($format, ['preview', 'xlsx', 'pdf', 'print'], true), 404);
        $data = $service->history($request->query());

        return $this->respond($data, $format, $service);
    }

    private function respond(array $data, string $format, ExportService $service)
    {
        if ($format === 'xlsx') {
            $response = Excel::download(new ReportSpreadsheet($data), $data['filename'].'.xlsx');
            $response->headers->set('Cache-Control', 'private, no-store');
            $response->headers->set('X-Content-Type-Options', 'nosniff');

            return $response;
        }
        if ($format === 'pdf') {
            $pdf = Pdf::loadView('exports.report', ['data' => $data, 'isPdf' => true, 'whatsapp' => ''])
                ->setPaper('a4', 'portrait');

            return $pdf->download($data['filename'].'.pdf')
                ->header('Cache-Control', 'private, no-store')
                ->header('X-Content-Type-Options', 'nosniff');
        }

        return response()->view('exports.report', [
            'data' => $data, 'isPdf' => false, 'whatsapp' => $service->whatsapp($data),
            'printMode' => $format === 'print',
        ])->header('Cache-Control', 'private, no-store')
            ->header('X-Content-Type-Options', 'nosniff');
    }
}
