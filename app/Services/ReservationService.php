<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\ReservationStatus;
use App\Exceptions\InsufficientCapacityException;
use App\Models\Event;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReservationService
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway,
    ) {}

    public function reserve(Event $event, int $userId, int $categoryId, int $quantity): Reservation
    {
        $reservation = DB::transaction(function () use ($event, $userId, $categoryId, $quantity) {
            $lockedEvent = Event::lockForUpdate()->findOrFail($event->id);

            if ($lockedEvent->available_seats < $quantity) {
                throw new InsufficientCapacityException(
                    "Only {$lockedEvent->available_seats} seat(s) available, requested {$quantity}."
                );
            }

            $lockedEvent->decrement('available_seats', $quantity);

            $reservation = Reservation::create([
                'event_id'           => $event->id,
                'user_id'            => $userId,
                'ticket_category_id' => $categoryId,
                'quantity'           => $quantity,
                'status'             => ReservationStatus::Pending,
                'expires_at'         => now()->addMinutes(30),
            ]);

            $reservation->update(['reference' => $reservation->id]);

            return $reservation;
        });

        $reservation->load('ticketCategory');

        try {
            $transactionId = $this->gateway->charge(
                $reservation->reference,
                $reservation->ticketCategory->price_cents * $reservation->quantity,
            );

            $reservation->update(['gateway_transaction_id' => $transactionId]);
        } catch (Throwable $e) {
            $this->failReservation($reservation);
            throw $e;
        }

        return $reservation->fresh(['event', 'ticketCategory']);
    }

    public function failReservation(Reservation $reservation): void
    {
        DB::transaction(function () use ($reservation) {
            $locked = Reservation::lockForUpdate()->findOrFail($reservation->id);

            if ($locked->status !== ReservationStatus::Pending) {
                return;
            }

            $locked->update(['status' => ReservationStatus::Failed]);

            Event::where('id', $locked->event_id)
                ->increment('available_seats', $locked->quantity);
        });
    }

    public function payReservation(Reservation $reservation): void
    {
        DB::transaction(function () use ($reservation) {
            $locked = Reservation::lockForUpdate()->findOrFail($reservation->id);

            if ($locked->status !== ReservationStatus::Pending) {
                return;
            }

            $locked->update([
                'status'  => ReservationStatus::Paid,
                'paid_at' => now(),
            ]);
        });
    }
}
