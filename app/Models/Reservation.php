<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'user_id',
        'ticket_category_id',
        'quantity',
        'status',
        'reference',
        'gateway_transaction_id',
        'expires_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'status'     => ReservationStatus::class,
            'expires_at' => 'datetime',
            'paid_at'    => 'datetime',
            'quantity'   => 'integer',
            'reference'  => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function ticketCategory(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class);
    }
}
