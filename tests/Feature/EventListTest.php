<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EventListTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_events_publicly_without_auth(): void
    {
        Event::factory(3)->create()->each(function (Event $event) {
            TicketCategory::factory()->create(['event_id' => $event->id, 'price_cents' => 2500]);
        });

        $this->getJson('/api/events')->assertOk();
    }

    public function test_returns_required_fields(): void
    {
        $organizer = User::factory()->create(['name' => 'Alice']);
        $event = Event::factory()->create([
            'organizer_id'    => $organizer->id,
            'available_seats' => 42,
        ]);
        TicketCategory::factory()->create(['event_id' => $event->id, 'price_cents' => 1500]);
        TicketCategory::factory()->create(['event_id' => $event->id, 'price_cents' => 5000]);

        $response = $this->getJson('/api/events')->assertOk();

        $response->assertJsonFragment([
            'organizer_name'       => 'Alice',
            'available_seats'      => 42,
            'cheapest_price_cents' => 1500,
        ]);
    }

    public function test_cheapest_price_is_the_minimum_regardless_of_insertion_order(): void
    {
        $event = Event::factory()->create();
        TicketCategory::factory()->create(['event_id' => $event->id, 'price_cents' => 9000]);
        TicketCategory::factory()->create(['event_id' => $event->id, 'price_cents' => 1200]);
        TicketCategory::factory()->create(['event_id' => $event->id, 'price_cents' => 4000]);

        $this->getJson('/api/events')
            ->assertOk()
            ->assertJsonFragment(['cheapest_price_cents' => 1200]);
    }

    public function test_returns_paginated_results(): void
    {
        Event::factory(20)->create()->each(function (Event $event) {
            TicketCategory::factory()->create(['event_id' => $event->id]);
        });

        $response = $this->getJson('/api/events')->assertOk();

        $response->assertJsonStructure([
            'data' => [['id', 'name', 'available_seats', 'organizer_name', 'cheapest_price_cents']],
            'meta' => ['total', 'per_page', 'current_page'],
        ]);
    }

    public function test_response_is_cached(): void
    {
        Cache::spy();

        Event::factory(2)->create()->each(fn ($e) => TicketCategory::factory()->create(['event_id' => $e->id]));

        $this->getJson('/api/events')->assertOk();

        Cache::shouldHaveReceived('remember')->once();
    }

    public function test_second_request_is_served_from_cache_without_querying_the_database(): void
    {
        Event::factory(2)->create()->each(fn ($e) => TicketCategory::factory()->create(['event_id' => $e->id]));

        $this->getJson('/api/events')->assertOk();

        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });

        $this->getJson('/api/events')->assertOk();

        $this->assertSame(0, $queries);
    }
}
