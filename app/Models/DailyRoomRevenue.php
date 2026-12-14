<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyRoomRevenue extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'business_date' => 'immutable_date',
            'room_revenue' => 'decimal:2',
            'is_locked' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function occupancy(): float
    {
        return $this->rooms_available > 0 ? $this->rooms_sold / $this->rooms_available : 0.0;
    }

    public function arr(): float
    {
        return $this->rooms_sold > 0 ? (float) $this->room_revenue / $this->rooms_sold : 0.0;
    }

    public function revpar(): float
    {
        return $this->rooms_available > 0 ? (float) $this->room_revenue / $this->rooms_available : 0.0;
    }

    public function activityLabel(): string
    {
        return 'Forecast revenue room '.$this->business_date?->format('d/m/Y');
    }
}
