<?php

declare(strict_types=1);

namespace App\Enum;

enum friendshipStatusEnum: string
{
    case PENDING = 'PENDING';
    case ACCEPTED = 'ACCEPTED';
    case REFUSED = 'REFUSED';
}
