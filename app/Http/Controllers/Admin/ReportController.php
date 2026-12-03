<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Services\ReportExportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportExportService $report)
    {
        //
    }

    public function index(): View
    {
        return view('admin.reports.index');
    }

    public function export(ReportRequest $request): StreamedResponse|RedirectResponse
    {
        $from = Carbon::parse($request->validated('from'))->startOfDay();
        $to = Carbon::parse($request->validated('to'))->endOfDay();

        $payload = $this->report->collect($from, $to);

        if (! $payload['has_data']) {
            return back()
                ->withErrors(['period' => 'Tidak ada data pada periode tersebut. Ubah periode atau pastikan data sudah tersedia.'])
                ->withInput();
        }

        $spreadsheet = $this->report->buildSpreadsheet($payload);
        $writer = new Xlsx($spreadsheet);

        $filename = 'laporan-ipl-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
