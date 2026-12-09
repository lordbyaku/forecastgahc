<?php

namespace App\Http\Controllers;

use App\Exports\BookingsExport;
use App\Exports\DailyRevenueExport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('reports.index');
    }

    public function bookings(Request $request): BinaryFileResponse
    {
        $month = $this->month($request);
        $cancel = $request->boolean('cancel');
        $name = ($cancel ? 'cancel-' : 'forecast-').$month->format('Y-m').'.xlsx';

        return Excel::download(new BookingsExport($month, $cancel), $name);
    }

    public function revenue(Request $request): BinaryFileResponse
    {
        Gate::authorize('manage-revenue');
        $month = $this->month($request);

        return Excel::download(new DailyRevenueExport($month), 'revenue-vhp-'.$month->format('Y-m').'.xlsx');
    }

    private function month(Request $request): CarbonImmutable
    {
        $period = (string) $request->query('period', now()->format('Y-m'));

        return preg_match('/^\d{4}-\d{2}$/', $period) ? CarbonImmutable::parse($period.'-01') : CarbonImmutable::today()->startOfMonth();
    }
}
