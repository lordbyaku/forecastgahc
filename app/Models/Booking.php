<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use LogsActivity, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'cut_off_date' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    public function sales(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_id');
    }

    public function segment(): BelongsTo
    {
        return $this->belongsTo(Segment::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(BookingRoom::class)->orderBy('check_in');
    }

    public function events(): HasMany
    {
        return $this->hasMany(BookingEvent::class)->orderBy('event_date')->orderBy('start_time');
    }

    public function roomRevenue(): float
    {
        return (float) $this->rooms->sum('revenue');
    }

    public function banquetRevenue(): float
    {
        return (float) $this->events->sum('revenue');
    }

    public function totalRevenue(): float
    {
        return $this->roomRevenue() + $this->banquetRevenue();
    }

    /** Tanggal pertama booking (akomodasi atau acara). */
    public function firstDate(): ?string
    {
        $dates = array_filter([
            $this->rooms->min('check_in')?->toDateString(),
            $this->events->min('event_date')?->toDateString(),
        ]);

        return $dates ? min($dates) : null;
    }
}
