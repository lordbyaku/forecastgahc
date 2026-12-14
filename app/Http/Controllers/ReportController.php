<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Exports\BookingsExport;
use App\Exports\ContactReportExport;
use App\Exports\DailyRevenueExport;
use App\Models\User;
use App\Services\ContactReportService;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('reports.index', ['period' => Period::fromRequest($request)]);
    }

    public function bookings(Request $request): BinaryFileResponse
    {
        $period = Period::fromRequest($request);
        $cancel = $request->boolean('cancel');
        $name = ($cancel ? 'cancel-' : 'forecast-').$period->slug().'.xlsx';

        return Excel::download(new BookingsExport($period, $cancel), $name);
    }

    public function revenue(Request $request): BinaryFileResponse
    {
        Gate::authorize('manage-revenue');
        $period = Period::fromRequest($request);

        return Excel::download(new DailyRevenueExport($period), 'forecast-revenue-room-'.$period->slug().'.xlsx');
    }

    /** Report kontak: Nama Company, PIC, No. telepon PIC. */
    public function contacts(Request $request, ContactReportService $service): View
    {
        [$period, $filters] = $this->contactFilters($request);

        return view('reports.contacts', [
            'period' => $period,
            'rows' => $service->rows($period, $filters),
            'salesList' => User::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => BookingStatus::options(),
        ]);
    }

    public function contactsExport(Request $request, ContactReportService $service): BinaryFileResponse
    {
        [$period, $filters] = $this->contactFilters($request);

        return Excel::download(new ContactReportExport($service->rows($period, $filters)), 'kontak-pic-'.$period->slug().'.xlsx');
    }

    private function contactFilters(Request $request): array
    {
        $status = $request->query('status');

        return [Period::fromRequest($request), [
            'status' => BookingStatus::tryFrom((string) $status)?->value,
            'sales' => $request->integer('sales') ?: null,
            'q' => mb_substr(trim((string) $request->query('q')), 0, 100) ?: null,
        ]];
    }
}
