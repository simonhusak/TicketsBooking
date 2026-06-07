<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

class TicketCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id'    => Event::factory(),
            'name'        => fake()->randomElement(['General Admission', 'VIP', 'Early Bird', 'Student']),
            'price_cents' => fake()->randomElement([1500, 2500, 3500, 5000, 7500, 10000]),
        ];
    }
}
