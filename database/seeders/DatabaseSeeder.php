<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $user = User::factory()->create([
            'name'  => 'Test User',
            'email' => 'test@example.com',
        ]);

        $token = $user->createToken('dev-token')->plainTextToken;
        File::put(storage_path('app/test_token.txt'), $token);

        $this->command->info("Test token written to storage/app/test_token.txt");

        $events = [
            [
                'name'        => 'Aurora Skies — Live in Concert',
                'description' => 'The Aurora Skies world tour lands for one night only, with a full live band and a brand-new stage production.',
                'capacity'    => 1200,
                'days'        => 21,
                'categories'  => [
                    ['Early Bird', 3500],
                    ['General Admission', 4500],
                    ['VIP Front Stage', 9500],
                ],
            ],
            [
                'name'        => 'Riverside Summer Music Festival 2026',
                'description' => 'Three days of live music across five stages on the riverbank, featuring headline acts and local talent.',
                'capacity'    => 5000,
                'days'        => 60,
                'categories'  => [
                    ['Day Pass', 6500],
                    ['Weekend Pass', 14900],
                    ['VIP Weekend', 29900],
                ],
            ],
            [
                'name'        => 'DevSummit 2026: Building at Scale',
                'description' => 'A full-day developer conference on distributed systems, performance, and reliability, with hands-on workshops.',
                'capacity'    => 800,
                'days'        => 45,
                'categories'  => [
                    ['Student', 7900],
                    ['Standard', 19900],
                    ['Workshop Pass', 34900],
                ],
            ],
            [
                'name'        => 'Hamlet — National Theatre',
                'description' => 'Shakespeare\'s timeless tragedy in a striking modern staging. Running time approximately three hours with one interval.',
                'capacity'    => 450,
                'days'        => 14,
                'categories'  => [
                    ['Balcony', 3200],
                    ['Stalls', 5800],
                    ['Premium', 8900],
                ],
            ],
            [
                'name'        => 'Midnight Comedy Club: Stand-Up Showcase',
                'description' => 'An intimate late-night line-up of five comedians, hosted by a rotating guest headliner. Over-18s only.',
                'capacity'    => 220,
                'days'        => 7,
                'categories'  => [
                    ['General Admission', 2500],
                    ['Front Row', 4500],
                ],
            ],
            [
                'name'        => 'City Half Marathon 2026 — Race Entry',
                'description' => 'A fast, flat 21.1 km course through the city centre, finishing in the old town square. Includes medal and race pack.',
                'capacity'    => 3000,
                'days'        => 90,
                'categories'  => [
                    ['Standard Entry', 4900],
                    ['Charity Entry', 7500],
                ],
            ],
        ];

        foreach ($events as $data) {
            $event = Event::create([
                'organizer_id'    => $user->id,
                'name'            => $data['name'],
                'description'     => $data['description'],
                'total_capacity'  => $data['capacity'],
                'available_seats' => $data['capacity'],
                'starts_at'       => now()->addDays($data['days']),
            ]);

            foreach ($data['categories'] as [$name, $priceCents]) {
                TicketCategory::create([
                    'event_id'    => $event->id,
                    'name'        => $name,
                    'price_cents' => $priceCents,
                ]);
            }
        }
    }
}
