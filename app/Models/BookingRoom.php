<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingRoom extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'check_in' => 'immutable_date',
            'check_out' => 'immutable_date',
            'rate' => 'decimal:2',
            'revenue' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // Room night & revenue selalu dihitung ulang di server, tidak dipercaya dari input.
        static::saving(function (BookingRoom $row) {
            $nights = max(0, (int) $row->check_in->diffInDays($row->check_out));
            $row->room_nights = $nights * (int) $row->rooms;
            $row->revenue = round($row->room_nights * (float) $row->rate, 2);
        });
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function nights(): int
    {
        return (int) $this->check_in->diffInDays($this->check_out);
    }

    /** Revenue yang jatuh di antara dua tanggal (per malam menginap). */
    public function revenueBetween(CarbonImmutable $from, CarbonImmutable $to): float
    {
        $start = $this->check_in->max($from);
        $end = $this->check_out->min($to->addDay());
        $nights = max(0, (int) $start->diffInDays($end, false));

        return $nights * (int) $this->rooms * (float) $this->rate;
    }

    public function roomNightsBetween(CarbonImmutable $from, CarbonImmutable $to): int
    {
        $start = $this->check_in->max($from);
        $end = $this->check_out->min($to->addDay());

        return max(0, (int) $start->diffInDays($end, false)) * (int) $this->rooms;
    }
}
