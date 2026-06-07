<?php

namespace App\Console\Commands;

use App\Enums\ReservationStatus;
use App\Models\Event;
use App\Models\Reservation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireReservationsCommand extends Command
{
    protected $signature   = 'reservations:expire';
    protected $description = 'Mark timed-out pending reservations as expired and restore their seats.';

    public function handle(): int
    {
        $expired = 0;

        Reservation::where('status', ReservationStatus::Pending)
            ->where('expires_at', '<', now())
            ->chunkById(100, function ($reservations) use (&$expired) {
                foreach ($reservations as $reservation) {
                    DB::transaction(function () use ($reservation, &$expired) {
                        $locked = Reservation::lockForUpdate()->findOrFail($reservation->id);

                        if ($locked->status !== ReservationStatus::Pending) {
                            return;
                        }

                        $locked->update(['status' => ReservationStatus::Expired]);

                        Event::where('id', $locked->event_id)
                            ->increment('available_seats', $locked->quantity);

                        $expired++;
                    });
                }
            });

        $this->info("Expired {$expired} reservation(s).");

        return self::SUCCESS;
    }
}
