<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\BookingRoom;
use App\Models\Budget;
use App\Models\DailyRoomRevenue;
use App\Support\DateRange;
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
    public function month(int $year, int $month): array
    {
        $from = CarbonImmutable::create($year, $month, 1);
        $to = $from->endOfMonth()->startOfDay();

        $budget = Budget::where(['year' => $year, 'month' => $month])->first();

        $vhp = DateRange::within(DailyRoomRevenue::query(), 'business_date', $from, $to)->get();
        $lastVhpDate = $vhp->max('business_date');
        $roomActual = (float) $vhp->sum('room_revenue');
        $roomSoldActual = (int) $vhp->sum('rooms_sold');

        $forecastFrom = $lastVhpDate ? $lastVhpDate->addDay() : $from;
        $roomForecast = 0.0;
        $roomNightsForecast = 0;
        $roomPipeline = 0.0;
        if ($forecastFrom->lte($to)) {
            foreach ($this->roomRows($forecastFrom, $to) as $row) {
                $value = $row->revenueBetween($forecastFrom, $to);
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
                $banquetConfirm += (float) $event->revenue;
            } else {
                $banquetPipeline += (float) $event->revenue;
            }
        }

        $room = $roomActual + $roomForecast;
        $total = $room + $banquetConfirm;
        $budgetRoom = (float) ($budget?->room_revenue ?? 0);
        $budgetBanquet = (float) ($budget?->banquet_revenue ?? 0);
        $budgetTotal = $budgetRoom + $budgetBanquet;

        return [
            'from' => $from,
            'to' => $to,
            'budget' => $budget,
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
            'per_sales' => $this->perSales($from, $to),
            'status_counts' => $this->statusCounts($from, $to),
        ];
    }

    /** Revenue per bulan dalam setahun: actual VHP + booking confirm, dibanding budget. */
    public function year(int $year): array
    {
        $from = CarbonImmutable::create($year, 1, 1);
        $to = CarbonImmutable::create($year, 12, 31);
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = ['actual' => 0.0, 'forecast' => 0.0, 'budget' => 0.0];
        }

        $vhpByMonth = [];
        foreach (DateRange::within(DailyRoomRevenue::query(), 'business_date', $from, $to)->get() as $row) {
            $m = (int) $row->business_date->month;
            $months[$m]['actual'] += (float) $row->room_revenue;
            if (! isset($vhpByMonth[$m]) || $row->business_date->gt($vhpByMonth[$m])) {
                $vhpByMonth[$m] = $row->business_date;
            }
        }

        foreach ($this->roomRows($from, $to, confirmedOnly: true) as $row) {
            for ($m = 1; $m <= 12; $m++) {
                $mFrom = CarbonImmutable::create($year, $m, 1);
                $mFrom = isset($vhpByMonth[$m]) ? $vhpByMonth[$m]->addDay() : $mFrom;
                $mTo = CarbonImmutable::create($year, $m, 1)->endOfMonth()->startOfDay();
                if ($mFrom->lte($mTo)) {
                    $months[$m]['forecast'] += $row->revenueBetween($mFrom, $mTo);
                }
            }
        }

        foreach ($this->eventRows($from, $to, confirmedOnly: true) as $event) {
            $months[(int) $event->event_date->month]['forecast'] += (float) $event->revenue;
        }

        foreach (Budget::where('year', $year)->get() as $budget) {
            $months[$budget->month]['budget'] = (float) $budget->room_revenue + (float) $budget->banquet_revenue;
        }

        return $months;
    }

    private function kpi(string $label, float $value, ?float $budget): array
    {
        return [
            'label' => $label,
            'value' => $value,
            'budget' => $budget,
            'ratio' => $budget ? $value / $budget : null,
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

    /** Revenue confirm per sales (room + banquet) dalam bulan. */
    private function perSales(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $totals = [];
        foreach ($this->roomRows($from, $to, true)->load('booking.sales') as $row) {
            $name = $row->booking->sales?->name ?? '-';
            $totals[$name] = ($totals[$name] ?? 0) + $row->revenueBetween($from, $to);
        }
        foreach ($this->eventRows($from, $to, true)->load('booking.sales') as $event) {
            $name = $event->booking->sales?->name ?? '-';
            $totals[$name] = ($totals[$name] ?? 0) + (float) $event->revenue;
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
