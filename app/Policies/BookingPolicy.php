<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

/** Siapa boleh melakukan apa. Status diperiksa ulang oleh BookingService di bawah kunci. */
class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id || $user->manages($booking->asset);
    }

    /** Menyetujui atau menolak. Tidak berlaku untuk pengajuan sendiri, termasuk bagi admin. */
    public function decide(User $user, Booking $booking): bool
    {
        return $booking->user_id !== $user->id && $user->manages($booking->asset);
    }

    /** Menyerahkan dan menerima kembali. */
    public function handover(User $user, Booking $booking): bool
    {
        return $user->manages($booking->asset);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        if (! in_array($booking->status, [BookingStatus::Pending, BookingStatus::Approved], true)) {
            return false;
        }

        return $user->isAdmin() || ($booking->user_id === $user->id && $booking->starts_at->isFuture());
    }
}
