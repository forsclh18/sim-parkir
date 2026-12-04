<?php

namespace App\Http\Controllers;

use App\Exports\TransactionsExport;
use App\Http\Requests\ReportFilterRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\VehicleType;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    private const PDF_MAX_ROWS = 3000;

    public function __construct(private ReportService $report)
    {
    }

    public function index(ReportFilterRequest $request): View
    {
        $f = $this->report->filters($request->validated());

        return view('reports.index', [
            'f'            => $f,
            'periods'      => ReportService::PERIODS,
            'summary'      => $this->report->summary($f),
            'byType'       => $this->report->byType($f),
            'byDay'        => $f['period'] === 'daily' ? collect() : $this->report->byDay($f),
            'tickets'      => $this->report->detailQuery($f)->paginate(25)->withQueryString(),
            'vehicleTypes' => VehicleType::withTrashed()->orderBy('name')->get(['id', 'name']),
            'officers'     => User::withTrashed()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function pdf(ReportFilterRequest $request): Response
    {
        $f    = $this->report->filters($request->validated());
        $rows = $this->report->detailQuery($f)->limit(self::PDF_MAX_ROWS + 1)->get();

        $pdf = Pdf::loadView('reports.pdf', [
            'f'           => $f,
            'summary'     => $this->report->summary($f),
            'byType'      => $this->report->byType($f),
            'rows'        => $rows->take(self::PDF_MAX_ROWS),
            'truncated'   => $rows->count() > self::PDF_MAX_ROWS,
            'maxRows'     => self::PDF_MAX_ROWS,
            'typeName'    => $f['vehicle_type_id'] ? VehicleType::withTrashed()->find($f['vehicle_type_id'])?->name : null,
            'officerName' => $f['user_id'] ? User::withTrashed()->find($f['user_id'])?->name : null,
            'printedBy'   => auth()->user()->name,
        ])->setPaper('a4', 'landscape');

        ActivityLog::record('export', "Export laporan PDF ({$f['label']})");

        return $pdf->download($this->filename($f, 'pdf'));
    }

    public function excel(ReportFilterRequest $request): BinaryFileResponse
    {
        $f = $this->report->filters($request->validated());

        ActivityLog::record('export', "Export laporan Excel ({$f['label']})");

        return Excel::download(new TransactionsExport($f, $this->report), $this->filename($f, 'xlsx'));
    }

    private function filename(array $f, string $ext): string
    {
        return Str::slug('laporan-parkir-' . $f['period'] . '-' . $f['start']->format('Ymd') . '-' . $f['end']->format('Ymd')) . '.' . $ext;
    }
}
