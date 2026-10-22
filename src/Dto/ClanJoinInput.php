<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Body of POST /api/clans/{id}/join: the invite code, only needed for clans joined by invitation.
 */
final class ClanJoinInput
{
    #[Groups(['clan:join'])]
    #[Assert\Length(max: 20)]
    public ?string $clanInviteCode = null;
}
