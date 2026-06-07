<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\Event;
use App\Models\Reservation;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReservationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id'              => Event::factory(),
            'user_id'               => User::factory(),
            'ticket_category_id'    => TicketCategory::factory(),
            'quantity'              => fake()->numberBetween(1, 5),
            'status'                => ReservationStatus::Pending,
            'reference'             => null,
            'gateway_transaction_id' => null,
            'expires_at'            => now()->addMinutes(30),
            'paid_at'               => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Reservation $reservation) {
            $reservation->update(['reference' => $reservation->id]);
        });
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status'  => ReservationStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => ['status' => ReservationStatus::Failed]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status'     => ReservationStatus::Expired,
            'expires_at' => now()->subMinutes(31),
        ]);
    }
}
