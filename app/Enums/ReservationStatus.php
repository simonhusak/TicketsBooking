<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Pending = 'pending';
    case Paid    = 'paid';
    case Failed  = 'failed';
    case Expired = 'expired';
}
