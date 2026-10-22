<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

final class ClanMessageInput
{
    #[Groups(['clan_message:write'])]
    #[Assert\NotBlank(message: 'Le message ne peut pas être vide.', normalizer: 'trim')]
    #[Assert\Length(max: 2000, maxMessage: 'Le message ne doit pas dépasser 2000 caractères.')]
    public ?string $messageContent = null;
}
