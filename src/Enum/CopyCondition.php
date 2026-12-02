<?php

declare(strict_types=1);

namespace App\Enum;

enum CopyCondition: string
{
    case Good = 'good';
    case Damaged = 'damaged';
    case Lost = 'lost';
}
