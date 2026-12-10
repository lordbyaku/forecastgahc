<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\BookingEvent;
use App\Models\MeetingRoom;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /** Rentang maksimal yang boleh ditampilkan sekaligus. */
    public const MAX_DAYS = 31;

    /**
     * Menormalkan rentang tanggal. Default: Senin–Minggu minggu ini.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function range(?string $from, ?string $to): array
    {
        try {
            $start = $from ? CarbonImmutable::parse($from)->startOfDay() : CarbonImmutable::today()->startOfWeek();
        } catch (\Throwable) {
            $start = CarbonImmutable::today()->startOfWeek();
        }
        try {
            $end = $to ? CarbonImmutable::parse($to)->startOfDay() : $start->addDays(6);
        } catch (\Throwable) {
            $end = $start->addDays(6);
        }

        if ($end->lt($start)) {
            $end = $start;
        }
        if ($start->diffInDays($end) >= self::MAX_DAYS) {
            $end = $start->addDays(self::MAX_DAYS - 1);
        }

        return [$start, $end];
    }

    /**
     * Grid ketersediaan: ruang x tanggal.
     *
     * @return array{rooms: Collection, dates: list<CarbonImmutable>, cells: array<int, array<string, list<array>>>}
     */
    public function grid(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rooms = MeetingRoom::active()->get();
        $footprints = MeetingRoom::footprints(MeetingRoom::query()->get(['id', 'part_room_ids']));
        $names = MeetingRoom::query()->pluck('name', 'id');
        $dates = array_map(fn ($d) => CarbonImmutable::parse($d), iterator_to_array(CarbonPeriod::create($from, $to)));

        $events = BookingEvent::query()
            ->with(['booking.sales', 'meetingRooms:id', 'functionType'])
            ->where(fn ($q) => DateRange::within($q, 'event_date', $from, $to))
            ->whereHas('booking', fn ($q) => $q->where('status', '!=', BookingStatus::Cancel->value))
            ->orderBy('start_time')
            ->get();

        $cells = [];
        foreach ($events as $event) {
            $direct = $event->meetingRooms->pluck('id')->all();
            $eventFootprint = [];
            foreach ($direct as $id) {
                $eventFootprint = array_merge($eventFootprint, $footprints[$id] ?? [$id]);
            }

            foreach ($rooms as $room) {
                $isDirect = in_array($room->id, $direct, true);
                // Ruang ikut terisi bila area fisiknya beririsan: bagian dari ruang gabungan yang dipakai,
                // atau ruang gabungan yang salah satu bagiannya dipakai.
                if (! $isDirect && ! array_intersect($footprints[$room->id] ?? [$room->id], $eventFootprint)) {
                    continue;
                }
                $cells[$room->id][$event->event_date->toDateString()][] = [
                    'booking_id' => $event->booking_id,
                    'company' => $event->booking->company_name,
                    'time' => $event->timeRange(),
                    'pax' => $event->pax,
                    'function' => $event->functionType?->name,
                    'status' => $event->booking->status,
                    'sales' => $event->booking->sales?->name,
                    // Nama ruang yang benar-benar dibooking, bila ruang ini terisi tidak langsung.
                    'via' => $isDirect ? null : collect($direct)->map(fn ($id) => $names[$id] ?? null)->filter()->join(', '),
                ];
            }
        }

        return ['rooms' => $rooms, 'dates' => $dates, 'cells' => $cells];
    }

    /**
     * Mencari acara lain yang memakai ruang yang sama pada jam yang bertabrakan.
     * Ruang gabungan ikut dihitung: booking "Jati" bentrok dengan "Jati 1", dan sebaliknya.
     *
     * @param  list<int>  $roomIds
     */
    public function conflicts(string $date, string $start, string $end, array $roomIds, ?int $exceptBookingId = null): Collection
    {
        if (! $roomIds) {
            return collect();
        }

        return BookingEvent::query()
            ->with(['booking.sales', 'meetingRooms'])
            ->whereDate('event_date', $date)
            ->where('start_time', '<', $this->normalizeTime($end))
            ->where('end_time', '>', $this->normalizeTime($start))
            ->whereHas('meetingRooms', fn ($q) => $q->whereIn('meeting_rooms.id', MeetingRoom::overlappingIds($roomIds)))
            ->whereHas('booking', function ($q) use ($exceptBookingId) {
                $q->where('status', '!=', BookingStatus::Cancel->value);
                if ($exceptBookingId) {
                    $q->where('id', '!=', $exceptBookingId);
                }
            })
            ->get();
    }

    public function normalizeTime(string $time): string
    {
        $time = str_replace('.', ':', trim($time));

        return strlen($time) === 5 ? $time.':00' : $time;
    }
}
