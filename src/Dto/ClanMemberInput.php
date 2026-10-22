<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

final class ClanMemberInput
{
    #[Groups(['clan:member'])]
    #[Assert\NotNull(message: 'Le joueur est obligatoire.')]
    public ?int $userId = null;
}
