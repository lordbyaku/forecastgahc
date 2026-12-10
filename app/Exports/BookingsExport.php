<?php

namespace App\Exports;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Support\DateRange;
use App\Support\Period;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Export per bulan dengan kolom yang mirip file Excel forecast lama.
 * Satu baris per akomodasi / acara.
 */
class BookingsExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    public function __construct(private readonly Period $period, private readonly bool $cancelled = false) {}

    public function title(): string
    {
        return mb_substr(($this->cancelled ? 'Cancel ' : '').str_replace(['/', '\\', '?', '*', '[', ']', ':'], '-', $this->period->label()), 0, 31);
    }

    public function headings(): array
    {
        return [
            'Company Name', 'Segment', 'Status', 'Sales In Charge',
            'C/I', 'C/O', 'Room Req', 'Type Room', 'Room Night', 'Total Room Night', 'Room Rate', 'Est. Room Rev',
            'Date', 'Time', 'Type of Function', 'Venue', 'Pax', 'Set Up', 'L', 'D', 'CB', 'Pck Rate', 'Est. BQT Rev',
            'Cut Off Date', 'Alasan Cancel',
        ];
    }

    public function array(): array
    {
        $f = $this->period->from->toDateString();
        $t = $this->period->to->toDateString();

        $bookings = Booking::query()
            ->with(['sales', 'segment', 'rooms.roomType', 'events.meetingRooms', 'events.functionType', 'events.setupStyle'])
            ->where(function ($q) use ($f, $t) {
                $q->whereHas('rooms', fn ($r) => DateRange::stayOverlaps($r, $f, $t))
                    ->orWhereHas('events', fn ($e) => DateRange::within($e, 'event_date', $f, $t));
            })
            ->where('status', $this->cancelled ? '=' : '!=', BookingStatus::Cancel->value)
            ->get()
            ->sortBy(fn ($b) => $b->firstDate());

        $rows = [];
        foreach ($bookings as $b) {
            $common = [$b->company_name, $b->segment?->name, $b->status->label(), $b->sales?->name];
            $tail = [$b->cut_off_date?->format('d/m/Y'), $b->cancel_reason];
            $blankRoom = array_fill(0, 8, null);
            $blankEvent = array_fill(0, 11, null);

            foreach ($b->rooms as $r) {
                $rows[] = array_merge($common, [
                    $r->check_in->format('d/m/Y'), $r->check_out->format('d/m/Y'), $r->rooms, $r->roomType?->name,
                    $r->nights(), $r->room_nights, (float) $r->rate, (float) $r->revenue,
                ], $blankEvent, $tail);
            }
            foreach ($b->events as $e) {
                $rows[] = array_merge($common, $blankRoom, [
                    $e->event_date->format('d/m/Y'), $e->timeRange(), $e->functionType?->name,
                    $e->meetingRooms->pluck('name')->join(', '), $e->pax, $e->setupStyle?->name,
                    $e->meal_lunch ? 1 : null, $e->meal_dinner ? 1 : null, $e->meal_coffee_break ? 1 : null,
                    (float) $e->package_rate, (float) $e->revenue,
                ], $tail);
            }
        }

        return $rows;
    }
}
