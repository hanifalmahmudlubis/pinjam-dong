<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'user_id' => User::factory(),
            'purpose' => 'Rapat koordinasi',
            'starts_at' => now()->addDay()->setTime(9, 0),
            'ends_at' => now()->addDay()->setTime(10, 0),
            'status' => BookingStatus::Approved,
        ];
    }

    public function slot(string $from, string $to): static
    {
        return $this->state(['starts_at' => $from, 'ends_at' => $to]);
    }

    public function status(BookingStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
