<?php
declare(strict_types=1);
namespace App\Enum;
enum ReservationState: string
{
    case Waiting = 'waiting';
    case Transit = 'transit';
    case Ready = 'ready';
    case Collected = 'collected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
}
