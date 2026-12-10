<?php

namespace App\Http\Controllers;

use App\Exports\SegmentReportExport;
use App\Services\SegmentReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SegmentReportController extends Controller
{
    /** Rentang maksimal dalam bulan. */
    public const MAX_MONTHS = 24;

    public function __construct(private readonly SegmentReportService $service) {}

    public function index(Request $request): View
    {
        [$from, $to] = $this->period($request);

        return view('segments.index', [
            'report' => $this->service->report($from, $to),
            'fromMonth' => $from->format('Y-m'),
            'toMonth' => $to->format('Y-m'),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        [$from, $to] = $this->period($request);
        $name = 'report-segment-'.$from->format('Y-m').($from->isSameMonth($to) ? '' : '_'.$to->format('Y-m')).'.xlsx';

        return Excel::download(new SegmentReportExport($this->service->report($from, $to)), $name);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} awal bulan "dari" s/d akhir bulan "sampai" */
    private function period(Request $request): array
    {
        $parse = function (?string $v, CarbonImmutable $default): CarbonImmutable {
            return $v && preg_match('/^\d{4}-\d{2}$/', $v) ? CarbonImmutable::parse($v.'-01') : $default;
        };
        $from = $parse($request->query('from'), CarbonImmutable::today()->startOfMonth());
        $to = $parse($request->query('to'), $from);
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInMonths($to) >= self::MAX_MONTHS) {
            $to = $from->addMonths(self::MAX_MONTHS - 1);
        }

        return [$from->startOfMonth(), $to->endOfMonth()->startOfDay()];
    }
}
