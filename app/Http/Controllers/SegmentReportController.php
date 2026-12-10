<?php

namespace App\Http\Controllers;

use App\Exports\SegmentReportExport;
use App\Services\SegmentReportService;
use App\Support\Period;
use App\Support\RevenueBasis;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SegmentReportController extends Controller
{
    public function __construct(private readonly SegmentReportService $service) {}

    public function index(Request $request): View
    {
        $period = Period::fromRequest($request);
        $basis = RevenueBasis::fromRequest($request);

        return view('segments.index', [
            'report' => $this->service->report($period->from, $period->to, $basis),
            'period' => $period,
            'basis' => $basis,
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $period = Period::fromRequest($request);
        $basis = RevenueBasis::fromRequest($request);

        return Excel::download(
            new SegmentReportExport($this->service->report($period->from, $period->to, $basis), $period),
            'report-segment-'.$period->slug().'-'.$basis.'.xlsx',
        );
    }
}
