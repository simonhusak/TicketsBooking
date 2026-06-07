<?php

namespace Tests\Feature;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\ReservationStatus;
use App\Models\Event;
use App\Models\Reservation;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\FakePaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReserveTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_reserve_tickets(): void
    {
        $user     = User::factory()->create();
        $event    = Event::factory()->create(['total_capacity' => 10, 'available_seats' => 10]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id, 'price_cents' => 2500]);

        $response = $this->actingAs($user)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => 3,
            ]);

        $response->assertCreated()
            ->assertJsonFragment(['status' => 'pending', 'quantity' => 3]);

        $this->assertEquals(7, $event->fresh()->available_seats);

        $this->assertDatabaseHas('reservations', [
            'event_id'           => $event->id,
            'user_id'            => $user->id,
            'ticket_category_id' => $category->id,
            'quantity'           => 3,
            'status'             => 'pending',
        ]);
    }

    public function test_reservation_stores_gateway_transaction_id(): void
    {
        $user     = User::factory()->create();
        $event    = Event::factory()->create(['available_seats' => 10]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id, 'price_cents' => 1000]);

        $this->actingAs($user)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => 1,
            ])
            ->assertCreated();

        $this->assertDatabaseMissing('reservations', ['gateway_transaction_id' => null]);
    }

    public function test_reservation_reference_equals_its_own_id(): void
    {
        $user     = User::factory()->create();
        $event    = Event::factory()->create(['available_seats' => 10]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);

        $this->actingAs($user)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => 1,
            ])
            ->assertCreated();

        $reservation = Reservation::first();
        $this->assertEquals($reservation->id, $reservation->reference);
    }

    public function test_reservation_is_rejected_when_event_is_full(): void
    {
        $user     = User::factory()->create();
        $event    = Event::factory()->create(['total_capacity' => 5, 'available_seats' => 0]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);

        $this->actingAs($user)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonFragment(['message' => 'Only 0 seat(s) available, requested 1.']);

        $this->assertEquals(0, $event->fresh()->available_seats);
        $this->assertDatabaseEmpty('reservations');
    }

    public function test_second_reservation_is_rejected_when_first_exhausted_seats(): void
    {
        $event    = Event::factory()->create(['total_capacity' => 5, 'available_seats' => 5]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);
        [$userA, $userB] = User::factory(2)->create();

        $this->actingAs($userA)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => 5,
            ])
            ->assertCreated();

        $this->actingAs($userB)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => 1,
            ])
            ->assertUnprocessable();

        $this->assertEquals(0, $event->fresh()->available_seats);
    }

    public function test_available_seats_never_goes_negative(): void
    {
        $user     = User::factory()->create();
        $event    = Event::factory()->create(['total_capacity' => 2, 'available_seats' => 2]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);

        $this->actingAs($user)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => 3,
            ])
            ->assertUnprocessable();

        $this->assertEquals(2, $event->fresh()->available_seats);
    }

    public function test_gateway_failure_restores_seats_and_marks_reservation_failed(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, fn () => new FakePaymentGateway(shouldFail: true));

        $user     = User::factory()->create();
        $event    = Event::factory()->create(['total_capacity' => 10, 'available_seats' => 10]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);

        $this->actingAs($user)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => 3,
            ])
            ->assertStatus(502);

        $this->assertEquals(10, $event->fresh()->available_seats);

        $this->assertDatabaseHas('reservations', [
            'event_id' => $event->id,
            'quantity' => 3,
            'status'   => ReservationStatus::Failed->value,
        ]);
    }

    public function test_gateway_timeout_restores_seats(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, fn () => new FakePaymentGateway(shouldTimeout: true));

        $user     = User::factory()->create();
        $event    = Event::factory()->create(['available_seats' => 10]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);

        $this->actingAs($user)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => 2,
            ])
            ->assertStatus(502);

        $this->assertEquals(10, $event->fresh()->available_seats);
    }

    public function test_exactly_10_tickets_is_accepted(): void
    {
        $user     = User::factory()->create();
        $event    = Event::factory()->create(['total_capacity' => 10, 'available_seats' => 10]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);

        $this->actingAs($user)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => 10,
            ])
            ->assertCreated();

        $this->assertEquals(0, $event->fresh()->available_seats);
    }

    public function test_quantity_above_10_is_rejected(): void
    {
        $user     = User::factory()->create();
        $event    = Event::factory()->create(['available_seats' => 100]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);

        $this->actingAs($user)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => 11,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
    }

    public function test_quantity_zero_is_rejected(): void
    {
        $user     = User::factory()->create();
        $event    = Event::factory()->create(['available_seats' => 100]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);

        $this->actingAs($user)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
    }

    public function test_negative_quantity_is_rejected(): void
    {
        $user     = User::factory()->create();
        $event    = Event::factory()->create(['available_seats' => 100]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);

        $this->actingAs($user)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $category->id,
                'quantity'           => -1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
    }

    public function test_ticket_category_from_different_event_is_rejected(): void
    {
        $user          = User::factory()->create();
        $event         = Event::factory()->create(['available_seats' => 10]);
        $otherCategory = TicketCategory::factory()->create();

        $this->actingAs($user)
            ->postJson("/api/events/{$event->id}/reserve", [
                'ticket_category_id' => $otherCategory->id,
                'quantity'           => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ticket_category_id');
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $event    = Event::factory()->create(['available_seats' => 10]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);

        $this->postJson("/api/events/{$event->id}/reserve", [
            'ticket_category_id' => $category->id,
            'quantity'           => 1,
        ])->assertUnauthorized();
    }
}
