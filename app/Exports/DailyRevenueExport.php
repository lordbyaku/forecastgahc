<?php

namespace App\Exports;

use App\Models\DailyRoomRevenue;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DailyRevenueExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function __construct(private readonly CarbonImmutable $month) {}

    public function headings(): array
    {
        return ['Tanggal', 'Room Available', 'Room Sold', 'Occ %', 'ARR', 'RevPAR', 'Room Revenue', 'Complimentary', 'House Use', 'Terkunci'];
    }

    public function array(): array
    {
        return DateRange::within(DailyRoomRevenue::query(), 'business_date', $this->month, $this->month->endOfMonth())
            ->orderBy('business_date')
            ->get()
            ->map(fn ($r) => [
                $r->business_date->format('d/m/Y'), $r->rooms_available, $r->rooms_sold,
                round($r->occupancy() * 100, 2), round($r->arr()), round($r->revpar()),
                (float) $r->room_revenue, $r->complimentary, $r->house_use, $r->is_locked ? 'Ya' : 'Tidak',
            ])->all();
    }
}
