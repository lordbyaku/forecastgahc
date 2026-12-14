<?php

namespace App\Http\Controllers;

use App\Imports\DailyRevenueImport;
use App\Models\Budget;
use App\Models\DailyRoomRevenue;
use App\Support\DateRange;
use App\Support\Format;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menu "Forecast Revenue Room": angka revenue room per tanggal yang diisi Admin/Manager.
 * Tanggal bebas (lalu maupun akan datang) dan bisa diubah/dihapus kapan saja; setiap perubahan tercatat di Riwayat.
 * Angka ini sudah dikurangi booking di aplikasi, sehingga di dashboard dijumlahkan dengan booking confirm.
 */
class DailyRevenueController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-revenue');

        $period = Period::fromRequest($request);

        $rows = DailyRoomRevenue::with('creator')
            ->where(fn ($q) => DateRange::within($q, 'business_date', $period->from, $period->to))
            ->orderBy('business_date')
            ->get();

        // Budget room = jumlah budget penuh tiap bulan yang tercakup.
        $budgetRoom = (float) Budget::query()->where(function ($q) use ($period) {
            foreach ($period->months() as [$y, $m]) {
                $q->orWhere(fn ($w) => $w->where('year', $y)->where('month', $m));
            }
        })->sum('room_revenue');

        return view('revenue.index', [
            'period' => $period,
            'rows' => $rows,
            'budgetRoom' => $budgetRoom,
            'editing' => $request->filled('date') ? DailyRoomRevenue::whereDate('business_date', $request->query('date'))->first() : null,
            'defaultAvailable' => $rows->last()?->rooms_available ?? DailyRoomRevenue::latest('business_date')->value('rooms_available'),
            'preview' => session('vhp_preview'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-revenue');

        $data = $request->validate([
            'business_date' => ['required', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'rooms_available' => ['required', 'integer', 'min:1', 'max:10000'],
            'rooms_sold' => ['required', 'integer', 'min:0', 'lte:rooms_available'],
            'room_revenue' => ['required', 'string', 'max:30'],
            'complimentary' => ['nullable', 'integer', 'min:0'],
            'house_use' => ['nullable', 'integer', 'min:0'],
        ], ['rooms_sold.lte' => 'Room sold tidak boleh melebihi room available.']);

        $existing = DailyRoomRevenue::whereDate('business_date', $data['business_date'])->first();
        $row = $existing ?? new DailyRoomRevenue(['business_date' => $data['business_date'], 'created_by' => $request->user()->id]);
        $row->fill([
            'rooms_available' => $data['rooms_available'],
            'rooms_sold' => $data['rooms_sold'],
            'room_revenue' => Format::parseNumber($data['room_revenue']),
            'complimentary' => $data['complimentary'] ?? 0,
            'house_use' => $data['house_use'] ?? 0,
            'is_locked' => false,
            'updated_by' => $request->user()->id,
        ])->save();

        return redirect()->route('revenue.index', Period::month($row->business_date->year, $row->business_date->month)->query())
            ->with('status', 'Forecast revenue room '.$row->business_date->format('d/m/Y').' tersimpan.');
    }

    public function destroy(DailyRoomRevenue $revenue): RedirectResponse
    {
        Gate::authorize('manage-revenue');
        $date = $revenue->business_date->format('d/m/Y');
        $revenue->delete();

        return back()->with('status', "Forecast revenue room {$date} dihapus.");
    }

    /** Tahap 1: upload file, tampilkan preview (belum disimpan). */
    public function importPreview(Request $request): RedirectResponse
    {
        Gate::authorize('manage-revenue');
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120']]);

        $import = new DailyRevenueImport;
        $rows = $import->parse($request->file('file'));

        return back()->with('vhp_preview', $rows);
    }

    /** Tahap 2: simpan baris valid dari preview. */
    public function importConfirm(Request $request): RedirectResponse
    {
        Gate::authorize('manage-revenue');
        $rows = $request->session()->pull('vhp_preview', []);
        $saved = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            if ($row['error']) {
                $skipped++;

                continue;
            }
            $existing = DailyRoomRevenue::whereDate('business_date', $row['business_date'])->first();
            $model = $existing ?? new DailyRoomRevenue(['business_date' => $row['business_date'], 'created_by' => $request->user()->id]);
            $model->fill([
                'rooms_available' => $row['rooms_available'],
                'rooms_sold' => $row['rooms_sold'],
                'room_revenue' => $row['room_revenue'],
                'complimentary' => $row['complimentary'],
                'house_use' => $row['house_use'],
                'source' => 'import',
                'is_locked' => false,
                'updated_by' => $request->user()->id,
            ])->save();
            $saved++;
        }

        return back()->with('status', "Import selesai: {$saved} tanggal tersimpan, {$skipped} dilewati.");
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('manage-revenue');

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, DailyRevenueImport::HEADERS);
            fputcsv($out, [now()->subDay()->toDateString(), 190, 120, 65000000, 0, 0]);
            fclose($out);
        }, 'template-forecast-revenue-room.csv', ['Content-Type' => 'text/csv']);
    }
}
