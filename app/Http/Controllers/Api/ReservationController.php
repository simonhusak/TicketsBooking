<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientCapacityException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReserveTicketsRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Event;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Throwable;

class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservationService,
    ) {}

    public function store(ReserveTicketsRequest $request, Event $event): JsonResponse
    {
        try {
            $reservation = $this->reservationService->reserve(
                event:      $event,
                userId:     $request->user()->id,
                categoryId: $request->integer('ticket_category_id'),
                quantity:   $request->integer('quantity'),
            );

            return (new ReservationResource($reservation))
                ->response()
                ->setStatusCode(201);

        } catch (InsufficientCapacityException $e) {
            return response()->json(['message' => $e->getMessage()], 422);

        } catch (Throwable) {
            return response()->json(['message' => 'Payment could not be initiated. Please try again.'], 502);
        }
    }
}
