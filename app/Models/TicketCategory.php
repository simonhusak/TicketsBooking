<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TicketCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'price_cents',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
        ];
    }
}
