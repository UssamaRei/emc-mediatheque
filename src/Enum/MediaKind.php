<?php

declare(strict_types=1);

namespace App\Enum;

enum MediaKind: string
{
    case Book = 'book';
    case Comic = 'comic';
    case Dvd = 'dvd';
}
