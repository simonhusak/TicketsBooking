<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentCallbackRequest;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;

class PaymentCallbackController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservationService,
    ) {}

    public function __invoke(PaymentCallbackRequest $request): JsonResponse
    {
        $data = $request->validated();

        $reservation = Reservation::where('reference', $data['reference'])->first();

        if (!$reservation) {
            return response()->json(['message' => 'ok']);
        }

        if ($data['status'] === 'paid') {
            $this->reservationService->payReservation($reservation);
        } else {
            $this->reservationService->failReservation($reservation);
        }

        return response()->json(['message' => 'ok']);
    }
}
