<?php

namespace App\Http\Controllers;

use App\Exports\BudgetReportExport;
use App\Models\Budget;
use App\Services\DashboardService;
use App\Support\Format;
use App\Support\RevenueBasis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Forecast vs Budget 12 bulan + input budget setahun sekaligus.
 */
class BudgetController extends Controller
{
    /** Kolom budget yang diinput per bulan. */
    public const FIELDS = [
        'room_revenue' => 'Room',
        'banquet_revenue' => 'Banquet',
        'outlet_revenue' => 'F&B Outlet',
        'other_revenue' => 'Other',
    ];

    public function __construct(private readonly DashboardService $dashboard) {}

    public function index(Request $request): View
    {
        $year = $this->year($request->query('year'));
        $basis = RevenueBasis::fromRequest($request);

        return view('budget.index', [
            'year' => $year,
            'basis' => $basis,
            'report' => $this->dashboard->budgetReport($year, $basis),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $year = $this->year($request->query('year'));
        $basis = RevenueBasis::fromRequest($request);

        return Excel::download(new BudgetReportExport($this->dashboard->budgetReport($year, $basis)), "forecast-vs-budget-{$year}-{$basis}.xlsx");
    }

    public function edit(int $year): View
    {
        Gate::authorize('manage-master');
        $year = $this->year($year);

        return view('budget.edit', [
            'year' => $year,
            'budgets' => Budget::where('year', $year)->get()->keyBy('month'),
            'previous' => Budget::where('year', $year - 1)->get()->keyBy('month'),
        ]);
    }

    /** Simpan 12 bulan sekaligus. Bulan yang semua kolomnya kosong tidak disimpan (budget lama dihapus). */
    public function update(Request $request, int $year): RedirectResponse
    {
        Gate::authorize('manage-master');
        $year = $this->year($year);

        $data = $request->validate([
            'budget' => ['array'],
            'budget.*' => ['array'],
            'budget.*.*' => ['nullable', 'string', 'max:25', 'regex:/^[\d.,\sRp]*$/i'],
        ], ['budget.*.*.regex' => 'Budget hanya boleh berisi angka.']);

        $saved = 0;
        DB::transaction(function () use ($data, $year, &$saved) {
            for ($m = 1; $m <= 12; $m++) {
                $input = $data['budget'][$m] ?? [];
                $values = [];
                foreach (array_keys(self::FIELDS) as $field) {
                    $values[$field] = Format::parseNumber($input[$field] ?? '');
                }

                $existing = Budget::where(['year' => $year, 'month' => $m])->first();
                if (array_sum($values) <= 0) {
                    $existing?->delete();

                    continue;
                }

                ($existing ?? new Budget(['year' => $year, 'month' => $m]))->fill($values)->save();
                $saved++;
            }
        });

        return redirect()->route('budget.index', ['year' => $year])
            ->with('status', "Budget {$year} tersimpan ({$saved} bulan).");
    }

    private function year(mixed $value): int
    {
        $year = (int) ($value ?: now()->year);

        return $year >= 2020 && $year <= 2100 ? $year : (int) now()->year;
    }
}
