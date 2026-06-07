<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Models\Event;
use App\Models\Reservation;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentCallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_paid_callback_transitions_pending_to_paid(): void
    {
        $reservation = $this->makePendingReservation(quantity: 3);

        $this->postJson('/api/payments/callback', [
            'reference' => $reservation->reference,
            'status'    => 'paid',
        ])->assertOk();

        $fresh = $reservation->fresh();
        $this->assertEquals(ReservationStatus::Paid, $fresh->status);
        $this->assertNotNull($fresh->paid_at);
    }

    public function test_failed_callback_transitions_pending_to_failed_and_restores_seats(): void
    {
        $event       = Event::factory()->create(['total_capacity' => 10, 'available_seats' => 7]);
        $reservation = $this->makePendingReservation(quantity: 3, event: $event);

        $this->postJson('/api/payments/callback', [
            'reference' => $reservation->reference,
            'status'    => 'failed',
        ])->assertOk();

        $this->assertEquals(ReservationStatus::Failed, $reservation->fresh()->status);
        $this->assertEquals(10, $event->fresh()->available_seats);
    }

    public function test_duplicate_paid_callback_is_silently_ignored(): void
    {
        $reservation = $this->makePendingReservation();

        $this->postJson('/api/payments/callback', ['reference' => $reservation->reference, 'status' => 'paid'])->assertOk();
        $paidAt = $reservation->fresh()->paid_at;

        $this->travel(5)->seconds();

        $this->postJson('/api/payments/callback', ['reference' => $reservation->reference, 'status' => 'paid'])->assertOk();

        $this->assertEquals($paidAt->toIso8601String(), $reservation->fresh()->paid_at->toIso8601String());
    }

    public function test_duplicate_failed_callback_restores_seats_only_once(): void
    {
        $event       = Event::factory()->create(['total_capacity' => 10, 'available_seats' => 7]);
        $reservation = $this->makePendingReservation(quantity: 3, event: $event);

        $this->postJson('/api/payments/callback', ['reference' => $reservation->reference, 'status' => 'failed'])->assertOk();
        $this->postJson('/api/payments/callback', ['reference' => $reservation->reference, 'status' => 'failed'])->assertOk();

        $this->assertEquals(ReservationStatus::Failed, $reservation->fresh()->status);
        $this->assertEquals(10, $event->fresh()->available_seats);
    }

    public function test_failed_callback_after_paid_does_not_revert_status(): void
    {
        $event       = Event::factory()->create(['total_capacity' => 10, 'available_seats' => 7]);
        $reservation = $this->makePendingReservation(quantity: 3, event: $event);

        $this->postJson('/api/payments/callback', ['reference' => $reservation->reference, 'status' => 'paid'])->assertOk();

        $this->postJson('/api/payments/callback', ['reference' => $reservation->reference, 'status' => 'failed'])->assertOk();

        $this->assertEquals(ReservationStatus::Paid, $reservation->fresh()->status);
        $this->assertEquals(7, $event->fresh()->available_seats);
    }

    public function test_paid_callback_after_failed_does_not_revive_reservation(): void
    {
        $reservation = $this->makePendingReservation();

        $this->postJson('/api/payments/callback', ['reference' => $reservation->reference, 'status' => 'failed'])->assertOk();
        $this->postJson('/api/payments/callback', ['reference' => $reservation->reference, 'status' => 'paid'])->assertOk();

        $this->assertEquals(ReservationStatus::Failed, $reservation->fresh()->status);
    }

    public function test_callback_for_expired_reservation_is_silently_ignored(): void
    {
        $event       = Event::factory()->create(['total_capacity' => 10, 'available_seats' => 10]);
        $reservation = Reservation::factory()->expired()->create([
            'event_id' => $event->id,
            'quantity' => 2,
        ]);

        $this->postJson('/api/payments/callback', [
            'reference' => $reservation->reference,
            'status'    => 'paid',
        ])->assertOk();

        $this->assertEquals(ReservationStatus::Expired, $reservation->fresh()->status);
        $this->assertEquals(10, $event->fresh()->available_seats);
    }

    public function test_unknown_reference_returns_200(): void
    {
        $this->postJson('/api/payments/callback', [
            'reference' => 99999999,
            'status'    => 'paid',
        ])->assertOk();
    }

    public function test_invalid_status_is_rejected(): void
    {
        $reservation = $this->makePendingReservation();

        $this->postJson('/api/payments/callback', [
            'reference' => $reservation->reference,
            'status'    => 'refunded',
        ])->assertUnprocessable();
    }

    public function test_missing_fields_are_rejected(): void
    {
        $this->postJson('/api/payments/callback', [])->assertUnprocessable();
    }

    private function makePendingReservation(int $quantity = 1, ?Event $event = null): Reservation
    {
        $event ??= Event::factory()->create([
            'total_capacity'  => 10,
            'available_seats' => 10 - $quantity,
        ]);

        return Reservation::factory()->create([
            'event_id' => $event->id,
            'user_id'  => User::factory()->create()->id,
            'ticket_category_id' => TicketCategory::factory()->create(['event_id' => $event->id])->id,
            'quantity' => $quantity,
            'status'   => ReservationStatus::Pending,
        ]);
    }
}
