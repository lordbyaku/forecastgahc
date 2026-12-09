<?php

namespace App\Http\Controllers;

use App\Services\AvailabilityService;
use App\Services\DashboardService;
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

    /** Data dashboard yang juga dipakai halaman share read-only. */
    public function data(Request $request): array
    {
        [$year, $month] = $this->period($request->query('period'));
        [$from, $to] = $this->availability->range($request->query('from'), $request->query('to'));

        return [
            'year' => $year,
            'month' => $month,
            'summary' => $this->dashboard->month($year, $month),
            'chart' => $this->dashboard->year($year),
            'grid' => $this->availability->grid($from, $to),
            'from' => $from,
            'to' => $to,
        ];
    }

    /** @return array{0:int,1:int} */
    private function period(?string $period): array
    {
        if ($period && preg_match('/^(\d{4})-(\d{2})$/', $period, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
            return [(int) $m[1], (int) $m[2]];
        }

        return [(int) now()->year, (int) now()->month];
    }
}
