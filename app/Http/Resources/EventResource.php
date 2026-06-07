<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cheapestPrice = $this->whenLoaded(
            'ticketCategories',
            fn () => $this->ticketCategories->min('price_cents'),
        );

        return [
            'id'                    => $this->id,
            'name'                  => $this->name,
            'description'           => $this->description,
            'organizer_name'        => $this->whenLoaded('organizer', fn () => $this->organizer->name),
            'available_seats'       => $this->available_seats,
            'total_capacity'        => $this->total_capacity,
            'cheapest_price_cents'  => $cheapestPrice,
            'starts_at'             => $this->starts_at->toIso8601String(),
            'ticket_categories'     => TicketCategoryResource::collection(
                $this->whenLoaded('ticketCategories')
            ),
        ];
    }
}
