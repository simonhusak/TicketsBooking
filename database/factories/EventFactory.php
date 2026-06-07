<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EventFactory extends Factory
{
    public function definition(): array
    {
        $capacity = fake()->numberBetween(50, 500);

        return [
            'organizer_id'    => User::factory(),
            'name'            => fake()->sentence(3),
            'description'     => fake()->paragraph(),
            'total_capacity'  => $capacity,
            'available_seats' => $capacity,
            'starts_at'       => fake()->dateTimeBetween('+1 week', '+6 months'),
        ];
    }
}
