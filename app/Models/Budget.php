<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Budget extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'room_revenue' => 'decimal:2',
            'banquet_revenue' => 'decimal:2',
            'outlet_revenue' => 'decimal:2',
            'other_revenue' => 'decimal:2',
        ];
    }

    public function total(): float
    {
        return (float) $this->room_revenue + (float) $this->banquet_revenue + (float) $this->outlet_revenue + (float) $this->other_revenue;
    }

    public function activityLabel(): string
    {
        return sprintf('Budget %02d/%d', $this->month, $this->year);
    }
}
