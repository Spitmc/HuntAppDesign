<?php

declare(strict_types=1);

namespace App\Enum;

enum teamRolesEnum: string
{
    case ROLE_OWNER = 'ROLE_OWNER';
    case ROLE_EDITOR = 'ROLE_EDITOR';
    case ROLE_VIEWER = 'ROLE_VIEWER';
}
