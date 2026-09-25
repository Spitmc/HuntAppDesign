<?php

declare(strict_types=1);

namespace App\Enum;

enum rolesEnum: string
{
    case ROLE_PLAYER = 'ROLE_PLAYER';
    case ROLE_DESIGNER = 'ROLE_DESIGNER';
    case ROLE_ADMIN = 'ROLE_ADMIN';
    case ROLE_SUSPENDED = 'ROLE_SUSPENDED';
}
