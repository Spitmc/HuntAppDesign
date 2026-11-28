<?php

declare(strict_types=1);

namespace App\Enum;

enum huntStatusEnum: string
{
    case HUNT_DRAFT = 'HUNT_DRAFT';
    case HUNT_PUBLISHED = 'HUNT_PUBLISHED';
    case HUNT_ARCHIVED = 'HUNT_ARCHIVED';
}
