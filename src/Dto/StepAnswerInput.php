<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

final class StepAnswerInput
{
    #[Groups(['step:answer'])]
    #[Assert\NotBlank(message: 'La réponse est obligatoire.', normalizer: 'trim')]
    #[Assert\Length(max: 255, maxMessage: 'La réponse ne doit pas dépasser 255 caractères.')]
    public ?string $answer = null;
}
