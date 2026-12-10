<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\BookingRoom;
use App\Models\Budget;
use App\Models\DailyRoomRevenue;
use App\Support\DateRange;
use App\Support\Period;
use App\Support\RevenueBasis;
use Carbon\CarbonImmutable;

/**
 * Perhitungan angka dashboard.
 *
 * - Room actual   : dari input VHP (daily_room_revenues).
 * - Room forecast : booking status confirm untuk malam SETELAH tanggal VHP terakhir.
 * - Banquet       : booking status confirm, berdasarkan tanggal acara.
 */
class DashboardService
{
    /** Ringkasan satu bulan penuh (dipakai Tanya Trisna & kompatibilitas). */
    public function month(int $year, int $month, string $basis = RevenueBasis::NETT): array
    {
        return $this->summary(Period::month($year, $month), $basis);
    }

    /**
     * Ringkasan dashboard untuk rentang tanggal.
     *
     * - Revenue: hanya yang jatuh di rentang.
     * - Budget penuh: jumlah budget penuh tiap bulan yang tercakup.
     * - Target periode (prorata): budget bulan ÷ jumlah hari bulan itu × jumlah hari rentang di bulan itu.
     * - Proyeksi: revenue bulan penuh yang tercakup (tgl 1 s/d akhir bulan) dibanding budget penuh;
     *   sisa = budget penuh − proyeksi.
     */
    public function summary(Period $period, string $basis = RevenueBasis::NETT): array
    {
        $from = $period->from;
        $to = $period->to;
        $nt = RevenueBasis::nettFactor($basis);

        $budgets = Budget::query()
            ->where(function ($q) use ($period) {
                foreach ($period->months() as [$y, $m]) {
                    $q->orWhere(fn ($w) => $w->where('year', $y)->where('month', $m));
                }
            })
            ->get();

        // Budget penuh & prorata per hari.
        $budgetFull = ['room' => 0.0, 'banquet' => 0.0];
        $budgetPro = ['room' => 0.0, 'banquet' => 0.0];
        foreach ($budgets as $budget) {
            $mStart = CarbonImmutable::create($budget->year, $budget->month, 1);
            $mEnd = $mStart->endOfMonth()->startOfDay();
            $days = (int) $from->max($mStart)->diffInDays($to->min($mEnd)) + 1;
            $share = max(0, $days) / $mStart->daysInMonth;
            foreach (['room' => 'room_revenue', 'banquet' => 'banquet_revenue'] as $k => $col) {
                $value = (float) $budget->{$col} * $nt;
                $budgetFull[$k] += $value;
                $budgetPro[$k] += $value * $share;
            }
        }
        $budgetFull['total'] = $budgetFull['room'] + $budgetFull['banquet'];
        $budgetPro['total'] = $budgetPro['room'] + $budgetPro['banquet'];

        $r = $this->revenue($from, $to, $basis);

        // Proyeksi bulan penuh (hanya dihitung ulang bila rentang bukan bulan penuh).
        $monthPeriod = new Period($from->startOfMonth(), $to->endOfMonth()->startOfDay());
        $isFullMonths = $monthPeriod->equals($period);
        $p = $isFullMonths ? $r : $this->revenue($monthPeriod->from, $monthPeriod->to, $basis);

        return [
            'period' => $period,
            'month_period' => $monthPeriod,
            'is_full_months' => $isFullMonths,
            'basis' => $basis,
            'from' => $from,
            'to' => $to,
            'budget_months' => $budgets->count(),
            'months_in_range' => count($period->months()),
            'last_vhp_date' => $r['last_vhp_date'],
            'room_actual' => $r['room_actual'],
            'room_sold_actual' => $r['room_sold_actual'],
            'room_forecast' => $r['room_forecast'],
            'room_nights_forecast' => $r['room_nights_forecast'],
            'room_pipeline' => $r['room_pipeline'],
            'banquet_confirm' => $r['banquet'],
            'banquet_pipeline' => $r['banquet_pipeline'],
            'kpis' => [
                $this->kpi('Total Room + Banquet', $r['total'], $budgetFull['total'], $budgetPro['total'], $p['total']),
                $this->kpi('Room Revenue (VHP + forecast)', $r['room'], $budgetFull['room'], $budgetPro['room'], $p['room']),
                $this->kpi('Banquet / Catering', $r['banquet'], $budgetFull['banquet'], $budgetPro['banquet'], $p['banquet']),
                $this->kpi('Pipeline (inquiry s/d tentative)', $r['room_pipeline'] + $r['banquet_pipeline'], null),
            ],
            'per_sales' => $this->perSales($from, $to, RevenueBasis::bookingFactor($basis)),
            'status_counts' => $this->statusCounts($from, $to),
        ];
    }

    /** Revenue room (VHP + forecast confirm setelah VHP terakhir) dan banquet dalam rentang, sesuai basis. */
    private function revenue(CarbonImmutable $from, CarbonImmutable $to, string $basis): array
    {
        $bk = RevenueBasis::bookingFactor($basis);
        $nt = RevenueBasis::nettFactor($basis);

        $vhp = DateRange::within(DailyRoomRevenue::query(), 'business_date', $from, $to)->get();
        $lastVhpDate = $vhp->max('business_date');
        $out = [
            'last_vhp_date' => $lastVhpDate,
            'room_actual' => (float) $vhp->sum('room_revenue') * $nt,
            'room_sold_actual' => (int) $vhp->sum('rooms_sold'),
            'room_forecast' => 0.0, 'room_nights_forecast' => 0, 'room_pipeline' => 0.0,
            'banquet' => 0.0, 'banquet_pipeline' => 0.0,
        ];

        $forecastFrom = $lastVhpDate ? $lastVhpDate->addDay() : $from;
        if ($forecastFrom->lte($to)) {
            foreach ($this->roomRows($forecastFrom, $to) as $row) {
                $value = $row->revenueBetween($forecastFrom, $to) * $bk;
                if ($row->booking->status === BookingStatus::Confirm) {
                    $out['room_forecast'] += $value;
                    $out['room_nights_forecast'] += $row->roomNightsBetween($forecastFrom, $to);
                } else {
                    $out['room_pipeline'] += $value;
                }
            }
        }

        foreach ($this->eventRows($from, $to) as $event) {
            $key = $event->booking->status === BookingStatus::Confirm ? 'banquet' : 'banquet_pipeline';
            $out[$key] += (float) $event->revenue * $bk;
        }

        $out['room'] = $out['room_actual'] + $out['room_forecast'];
        $out['total'] = $out['room'] + $out['banquet'];

        return $out;
    }

    /** Revenue per bulan dalam setahun untuk grafik dashboard: actual VHP + booking confirm, dibanding budget. */
    public function year(int $year, string $basis = RevenueBasis::NETT): array
    {
        $months = [];
        foreach ($this->budgetReport($year, $basis)['months'] as $m => $row) {
            $months[$m] = [
                'actual' => $row['room_actual'],
                'forecast' => $row['room_forecast'] + $row['banquet'],
                'budget' => $row['budget_total'],
            ];
        }

        return $months;
    }

    /**
     * Laporan Forecast vs Budget 12 bulan, dipisah Room dan Banquet.
     * Definisi sama dengan dashboard bulanan: room = VHP + confirm setelah tanggal VHP terakhir di bulan itu,
     * banquet = acara confirm. Pipeline = inquiry s/d tentative (tidak dihitung ke pencapaian).
     *
     * @return array{year: int, months: array<int, array<string, float|bool|null>>, total: array<string, float|bool|null>}
     */
    public function budgetReport(int $year, string $basis = RevenueBasis::NETT): array
    {
        $bk = RevenueBasis::bookingFactor($basis);
        $nt = RevenueBasis::nettFactor($basis);
        $from = CarbonImmutable::create($year, 1, 1);
        $to = CarbonImmutable::create($year, 12, 31);
        $keys = ['room_actual', 'room_forecast', 'room_pipeline', 'banquet', 'banquet_pipeline', 'budget_room', 'budget_banquet'];
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = array_fill_keys($keys, 0.0) + ['has_budget' => false];
        }

        $lastVhp = [];
        foreach (DateRange::within(DailyRoomRevenue::query(), 'business_date', $from, $to)->get() as $row) {
            $m = (int) $row->business_date->month;
            $months[$m]['room_actual'] += (float) $row->room_revenue * $nt;
            if (! isset($lastVhp[$m]) || $row->business_date->gt($lastVhp[$m])) {
                $lastVhp[$m] = $row->business_date;
            }
        }

        // Jendela forecast per bulan: setelah tanggal VHP terakhir bulan itu, sampai akhir bulan.
        $windows = [];
        for ($m = 1; $m <= 12; $m++) {
            $mStart = CarbonImmutable::create($year, $m, 1);
            $windows[$m] = [isset($lastVhp[$m]) ? CarbonImmutable::parse($lastVhp[$m])->addDay()->startOfDay() : $mStart, $mStart->endOfMonth()->startOfDay()];
        }

        foreach ($this->roomRows($from, $to) as $row) {
            $key = $row->booking->status === BookingStatus::Confirm ? 'room_forecast' : 'room_pipeline';
            foreach ($windows as $m => [$wFrom, $wTo]) {
                if ($wFrom->lte($wTo)) {
                    $months[$m][$key] += $row->revenueBetween($wFrom, $wTo) * $bk;
                }
            }
        }

        foreach ($this->eventRows($from, $to) as $event) {
            $key = $event->booking->status === BookingStatus::Confirm ? 'banquet' : 'banquet_pipeline';
            $months[(int) $event->event_date->month][$key] += (float) $event->revenue * $bk;
        }

        foreach (Budget::where('year', $year)->get() as $budget) {
            $months[$budget->month]['budget_room'] = (float) $budget->room_revenue * $nt;
            $months[$budget->month]['budget_banquet'] = (float) $budget->banquet_revenue * $nt;
            $months[$budget->month]['has_budget'] = true;
        }

        $total = array_fill_keys($keys, 0.0) + ['has_budget' => false];
        foreach ($months as $m => $row) {
            foreach ($keys as $k) {
                $total[$k] += $row[$k];
            }
            $total['has_budget'] = $total['has_budget'] || $row['has_budget'];
            $months[$m] = $this->withVariance($row);
        }

        return ['year' => $year, 'basis' => $basis, 'months' => $months, 'total' => $this->withVariance($total)];
    }

    /** Menambah total, selisih (variance) dan % pencapaian terhadap budget. */
    private function withVariance(array $row): array
    {
        $pct = fn (float $value, float $budget) => $budget > 0 ? $value / $budget : null;

        $row['room_total'] = $row['room_actual'] + $row['room_forecast'];
        $row['total'] = $row['room_total'] + $row['banquet'];
        $row['budget_total'] = $row['budget_room'] + $row['budget_banquet'];
        $row['pipeline'] = $row['room_pipeline'] + $row['banquet_pipeline'];
        $row['room_var'] = $row['room_total'] - $row['budget_room'];
        $row['banquet_var'] = $row['banquet'] - $row['budget_banquet'];
        $row['total_var'] = $row['total'] - $row['budget_total'];
        $row['room_pct'] = $pct($row['room_total'], $row['budget_room']);
        $row['banquet_pct'] = $pct($row['banquet'], $row['budget_banquet']);
        $row['total_pct'] = $pct($row['total'], $row['budget_total']);

        return $row;
    }

    /**
     * KPI + perbandingan budget.
     * gap > 0 = masih kurang, gap < 0 = sudah melampaui. Versi *_prorata memakai target periode.
     */
    private function kpi(string $label, float $value, ?float $budget, ?float $prorata = null, ?float $projection = null): array
    {
        $ratio = fn (float $a, ?float $b) => $b ? $a / $b : null;

        return [
            'label' => $label,
            'value' => $value,
            'budget' => $budget,
            'ratio' => $ratio($value, $budget),
            'gap' => $budget ? $budget - $value : null,
            'gap_ratio' => $budget ? ($budget - $value) / $budget : null,
            'budget_prorata' => $prorata,
            'ratio_prorata' => $ratio($value, $prorata),
            'gap_prorata' => $prorata ? $prorata - $value : null,
            'gap_prorata_ratio' => $prorata ? ($prorata - $value) / $prorata : null,
            'projection' => $projection,
            'projection_ratio' => $projection !== null ? $ratio($projection, $budget) : null,
            'remaining' => $budget && $projection !== null ? max(0, $budget - $projection) : null,
        ];
    }

    private function roomRows(CarbonImmutable $from, CarbonImmutable $to, bool $confirmedOnly = false)
    {
        return BookingRoom::query()
            ->with('booking')
            ->where(fn ($q) => DateRange::stayOverlaps($q, $from, $to))
            ->whereHas('booking', function ($q) use ($confirmedOnly) {
                $confirmedOnly
                    ? $q->where('status', BookingStatus::Confirm->value)
                    : $q->where('status', '!=', BookingStatus::Cancel->value);
            })
            ->get();
    }

    private function eventRows(CarbonImmutable $from, CarbonImmutable $to, bool $confirmedOnly = false)
    {
        return BookingEvent::query()
            ->with('booking')
            ->where(fn ($q) => DateRange::within($q, 'event_date', $from, $to))
            ->whereHas('booking', function ($q) use ($confirmedOnly) {
                $confirmedOnly
                    ? $q->where('status', BookingStatus::Confirm->value)
                    : $q->where('status', '!=', BookingStatus::Cancel->value);
            })
            ->get();
    }

    /** Revenue confirm per sales (room + banquet) dalam rentang, sesuai basis. */
    private function perSales(CarbonImmutable $from, CarbonImmutable $to, float $factor = 1.0): array
    {
        $totals = [];
        foreach ($this->roomRows($from, $to, true)->load('booking.sales') as $row) {
            $name = $row->booking->sales?->name ?? '-';
            $totals[$name] = ($totals[$name] ?? 0) + $row->revenueBetween($from, $to) * $factor;
        }
        foreach ($this->eventRows($from, $to, true)->load('booking.sales') as $event) {
            $name = $event->booking->sales?->name ?? '-';
            $totals[$name] = ($totals[$name] ?? 0) + (float) $event->revenue * $factor;
        }
        $totals = array_filter($totals, fn ($v) => $v > 0.5); // sales tanpa nilai di periode tidak ditampilkan
        arsort($totals);

        return $totals;
    }

    /** Jumlah booking per status yang punya tanggal di bulan ini. */
    private function statusCounts(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $f = $from->toDateString();
        $t = $to->toDateString();
        $ids = Booking::query()
            ->where(function ($q) use ($f, $t) {
                $q->whereHas('rooms', fn ($r) => DateRange::stayOverlaps($r, $f, $t))
                    ->orWhereHas('events', fn ($e) => DateRange::within($e, 'event_date', $f, $t));
            })
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $out = [];
        foreach (BookingStatus::cases() as $status) {
            $out[$status->value] = (int) ($ids[$status->value] ?? 0);
        }

        return $out;
    }
}
