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
     * Revenue hanya yang jatuh di rentang; budget = jumlah budget penuh tiap bulan yang tercakup.
     */
    public function summary(Period $period, string $basis = RevenueBasis::NETT): array
    {
        $from = $period->from;
        $to = $period->to;
        $bk = RevenueBasis::bookingFactor($basis);
        $nt = RevenueBasis::nettFactor($basis);

        $budgets = Budget::query()
            ->where(function ($q) use ($period) {
                foreach ($period->months() as [$y, $m]) {
                    $q->orWhere(fn ($w) => $w->where('year', $y)->where('month', $m));
                }
            })
            ->get();

        $vhp = DateRange::within(DailyRoomRevenue::query(), 'business_date', $from, $to)->get();
        $lastVhpDate = $vhp->max('business_date');
        $roomActual = (float) $vhp->sum('room_revenue') * $nt;
        $roomSoldActual = (int) $vhp->sum('rooms_sold');

        $forecastFrom = $lastVhpDate ? $lastVhpDate->addDay() : $from;
        $roomForecast = 0.0;
        $roomNightsForecast = 0;
        $roomPipeline = 0.0;
        if ($forecastFrom->lte($to)) {
            foreach ($this->roomRows($forecastFrom, $to) as $row) {
                $value = $row->revenueBetween($forecastFrom, $to) * $bk;
                if ($row->booking->status === BookingStatus::Confirm) {
                    $roomForecast += $value;
                    $roomNightsForecast += $row->roomNightsBetween($forecastFrom, $to);
                } else {
                    $roomPipeline += $value;
                }
            }
        }

        $banquetConfirm = 0.0;
        $banquetPipeline = 0.0;
        foreach ($this->eventRows($from, $to) as $event) {
            if ($event->booking->status === BookingStatus::Confirm) {
                $banquetConfirm += (float) $event->revenue * $bk;
            } else {
                $banquetPipeline += (float) $event->revenue * $bk;
            }
        }

        $room = $roomActual + $roomForecast;
        $total = $room + $banquetConfirm;
        $budgetRoom = (float) $budgets->sum('room_revenue') * $nt;
        $budgetBanquet = (float) $budgets->sum('banquet_revenue') * $nt;
        $budgetTotal = $budgetRoom + $budgetBanquet;

        return [
            'period' => $period,
            'basis' => $basis,
            'from' => $from,
            'to' => $to,
            'budget_months' => $budgets->count(),
            'months_in_range' => count($period->months()),
            'last_vhp_date' => $lastVhpDate,
            'room_actual' => $roomActual,
            'room_sold_actual' => $roomSoldActual,
            'room_forecast' => $roomForecast,
            'room_nights_forecast' => $roomNightsForecast,
            'room_pipeline' => $roomPipeline,
            'banquet_confirm' => $banquetConfirm,
            'banquet_pipeline' => $banquetPipeline,
            'kpis' => [
                $this->kpi('Total Room + Banquet', $total, $budgetTotal),
                $this->kpi('Room Revenue (VHP + forecast)', $room, $budgetRoom),
                $this->kpi('Banquet / Catering', $banquetConfirm, $budgetBanquet),
                $this->kpi('Pipeline (inquiry s/d tentative)', $roomPipeline + $banquetPipeline, null),
            ],
            'per_sales' => $this->perSales($from, $to, $bk),
            'status_counts' => $this->statusCounts($from, $to),
        ];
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

    /** KPI + selisih ke budget: gap > 0 berarti masih kurang, gap < 0 berarti sudah melampaui. */
    private function kpi(string $label, float $value, ?float $budget): array
    {
        return [
            'label' => $label,
            'value' => $value,
            'budget' => $budget,
            'ratio' => $budget ? $value / $budget : null,
            'gap' => $budget ? $budget - $value : null,
            'gap_ratio' => $budget ? ($budget - $value) / $budget : null,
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
