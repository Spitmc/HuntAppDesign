<?php

declare(strict_types=1);

namespace App\Enum;

enum clanJoinModeEnum: string
{
    case CLAN_INVITE = 'CLAN_INVITE';
    case CLAN_OPEN = 'CLAN_OPEN';
}
