<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Booking $booking): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->canWrite();
    }

    /** Sales hanya boleh mengubah booking miliknya; admin & manager semua. */
    public function update(User $user, Booking $booking): bool
    {
        return $user->isManagerOrAdmin()
            || ($user->canWrite() && $booking->sales_id === $user->id);
    }

    public function delete(User $user, Booking $booking): bool
    {
        return $user->isManagerOrAdmin();
    }
}
