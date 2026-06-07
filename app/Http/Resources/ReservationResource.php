<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'reference'              => $this->reference,
            'status'                 => $this->status->value,
            'quantity'               => $this->quantity,
            'expires_at'             => $this->expires_at->toIso8601String(),
            'paid_at'                => $this->paid_at?->toIso8601String(),
            'gateway_transaction_id' => $this->gateway_transaction_id,
            'event'                  => new EventResource($this->whenLoaded('event')),
            'ticket_category'        => new TicketCategoryResource($this->whenLoaded('ticketCategory')),
        ];
    }
}
