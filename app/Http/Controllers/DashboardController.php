<?php

namespace App\Http\Controllers;

use App\Services\AvailabilityService;
use App\Services\DashboardService;
use App\Support\Period;
use App\Support\RevenueBasis;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboard,
        private readonly AvailabilityService $availability,
    ) {}

    public function index(Request $request): View
    {
        return view('dashboard.index', $this->data($request) + ['readOnly' => false]);
    }

    /**
     * Data dashboard yang juga dipakai halaman share read-only.
     * Filter revenue memakai `start`/`end` (from/to sudah dipakai grid availability).
     */
    public function data(Request $request): array
    {
        $period = Period::fromRequest($request, 'start', 'end');
        $basis = RevenueBasis::fromRequest($request);
        [$from, $to] = $this->availability->range($request->query('from'), $request->query('to'));

        return [
            'period' => $period,
            'basis' => $basis,
            'year' => (int) $period->from->year,
            'summary' => $this->dashboard->summary($period, $basis),
            'chart' => $this->dashboard->year((int) $period->from->year, $basis),
            'grid' => $this->availability->grid($from, $to),
            'from' => $from,
            'to' => $to,
        ];
    }
}
