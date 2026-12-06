<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Receipt = 'receipt';
    case Sale = 'sale';
    case Adjustment = 'adjustment';
    case Return = 'return';
    case Reservation = 'reservation';
    case Release = 'release';
}
