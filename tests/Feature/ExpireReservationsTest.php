<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Models\Event;
use App\Models\Reservation;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpireReservationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_pending_reservation_is_marked_expired_and_seats_restored(): void
    {
        $event       = Event::factory()->create(['total_capacity' => 10, 'available_seats' => 7]);
        $reservation = $this->makeExpiredPendingReservation(quantity: 3, event: $event);

        $this->artisan('reservations:expire')->assertExitCode(0);

        $this->assertEquals(ReservationStatus::Expired, $reservation->fresh()->status);
        $this->assertEquals(10, $event->fresh()->available_seats);
    }

    public function test_multiple_expired_reservations_are_all_processed(): void
    {
        $event = Event::factory()->create(['total_capacity' => 20, 'available_seats' => 14]);

        $r1 = $this->makeExpiredPendingReservation(quantity: 3, event: $event);
        $r2 = $this->makeExpiredPendingReservation(quantity: 3, event: $event);

        $this->artisan('reservations:expire')->assertExitCode(0);

        $this->assertEquals(ReservationStatus::Expired, $r1->fresh()->status);
        $this->assertEquals(ReservationStatus::Expired, $r2->fresh()->status);
        $this->assertEquals(20, $event->fresh()->available_seats);
    }

    public function test_non_expired_pending_reservation_is_not_touched(): void
    {
        $event = Event::factory()->create(['total_capacity' => 10, 'available_seats' => 7]);

        $reservation = Reservation::factory()->create([
            'event_id'   => $event->id,
            'user_id'    => User::factory()->create()->id,
            'ticket_category_id' => TicketCategory::factory()->create(['event_id' => $event->id])->id,
            'quantity'   => 3,
            'status'     => ReservationStatus::Pending,
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->artisan('reservations:expire')->assertExitCode(0);

        $this->assertEquals(ReservationStatus::Pending, $reservation->fresh()->status);
        $this->assertEquals(7, $event->fresh()->available_seats);
    }

    public function test_paid_reservation_past_expiry_is_not_expired(): void
    {
        $event = Event::factory()->create(['total_capacity' => 10, 'available_seats' => 7]);

        $reservation = Reservation::factory()->paid()->create([
            'event_id'   => $event->id,
            'user_id'    => User::factory()->create()->id,
            'ticket_category_id' => TicketCategory::factory()->create(['event_id' => $event->id])->id,
            'quantity'   => 3,
            'expires_at' => now()->subMinutes(1),
        ]);

        $this->artisan('reservations:expire')->assertExitCode(0);

        $this->assertEquals(ReservationStatus::Paid, $reservation->fresh()->status);
        $this->assertEquals(7, $event->fresh()->available_seats);
    }

    public function test_failed_reservation_past_expiry_is_not_re_processed(): void
    {
        $event = Event::factory()->create(['total_capacity' => 10, 'available_seats' => 10]);

        $reservation = Reservation::factory()->failed()->create([
            'event_id'   => $event->id,
            'user_id'    => User::factory()->create()->id,
            'ticket_category_id' => TicketCategory::factory()->create(['event_id' => $event->id])->id,
            'quantity'   => 3,
            'expires_at' => now()->subMinutes(1),
        ]);

        $this->artisan('reservations:expire')->assertExitCode(0);

        $this->assertEquals(ReservationStatus::Failed, $reservation->fresh()->status);
        $this->assertEquals(10, $event->fresh()->available_seats);
    }

    public function test_reservation_paid_by_webhook_before_expiry_runs_is_left_paid(): void
    {
        $event       = Event::factory()->create(['total_capacity' => 10, 'available_seats' => 7]);
        $reservation = $this->makeExpiredPendingReservation(quantity: 3, event: $event);

        $this->postJson('/api/payments/callback', [
            'reference' => $reservation->reference,
            'status'    => 'paid',
        ])->assertOk();

        $this->artisan('reservations:expire')->assertExitCode(0);

        $this->assertEquals(ReservationStatus::Paid, $reservation->fresh()->status);
        $this->assertEquals(7, $event->fresh()->available_seats);
    }

    private function makeExpiredPendingReservation(int $quantity, Event $event): Reservation
    {
        return Reservation::factory()->create([
            'event_id'           => $event->id,
            'user_id'            => User::factory()->create()->id,
            'ticket_category_id' => TicketCategory::factory()->create(['event_id' => $event->id])->id,
            'quantity'           => $quantity,
            'status'             => ReservationStatus::Pending,
            'expires_at'         => now()->subMinutes(1),
        ]);
    }
}
