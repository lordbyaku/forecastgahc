<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BookingEvent extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'event_date' => 'immutable_date',
            'package_rate' => 'decimal:2',
            'revenue' => 'decimal:2',
            'meal_lunch' => 'boolean',
            'meal_dinner' => 'boolean',
            'meal_coffee_break' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (BookingEvent $row) {
            $row->revenue = round((int) $row->pax * (float) $row->package_rate, 2);
        });
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function meetingRooms(): BelongsToMany
    {
        return $this->belongsToMany(MeetingRoom::class);
    }

    public function functionType(): BelongsTo
    {
        return $this->belongsTo(FunctionType::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(MeetingPackage::class, 'meeting_package_id');
    }

    public function setupStyle(): BelongsTo
    {
        return $this->belongsTo(SetupStyle::class);
    }

    public function timeRange(): string
    {
        return substr($this->start_time, 0, 5).'–'.substr($this->end_time, 0, 5);
    }
}
