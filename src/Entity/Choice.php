<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\ChoiceRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ChoiceRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_DESIGNER')"),
        new Get(security: "is_granted('ROLE_DESIGNER')"),
        new Post(security: "is_granted('ROLE_ADMIN')"),
        new Patch(security: "is_granted('ROLE_ADMIN')"),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
    ],
    normalizationContext: ['groups' => ['choice:read']],
    denormalizationContext: ['groups' => ['choice:write']],
)]
class Choice
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['choice:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['choice:read', 'choice:write'])]
    #[Assert\NotBlank(message: 'Le libellé du choix est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le libellé du choix ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $choiceLabel = null;

    #[ORM\Column]
    #[Groups(['choice:read', 'choice:write'])]
    #[Assert\NotNull(message: 'Indiquez si ce choix est la bonne réponse.')]
    private ?bool $isCorrect = null;

    #[ORM\Column]
    #[Assert\GreaterThanOrEqual(1, message: 'La position du choix doit être supérieure ou égale à {{ compared_value }}.')]
    #[Groups(['choice:read', 'choice:write'])]
    #[Assert\NotNull(message: 'La position du choix est obligatoire.')]
    private ?int $choicePosition = null;

    #[ORM\ManyToOne(inversedBy: 'choices')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['choice:read', 'choice:write'])]
    #[Assert\NotNull(message: 'L\'énigme associée est obligatoire.')]
    private ?Riddle $riddle = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChoiceLabel(): ?string
    {
        return $this->choiceLabel;
    }

    public function setChoiceLabel(string $choiceLabel): static
    {
        $this->choiceLabel = $choiceLabel;

        return $this;
    }

    public function isCorrect(): ?bool
    {
        return $this->isCorrect;
    }

    public function setIsCorrect(bool $isCorrect): static
    {
        $this->isCorrect = $isCorrect;

        return $this;
    }

    public function getChoicePosition(): ?int
    {
        return $this->choicePosition;
    }

    public function setChoicePosition(int $choicePosition): static
    {
        $this->choicePosition = $choicePosition;

        return $this;
    }

    public function getRiddle(): ?Riddle
    {
        return $this->riddle;
    }

    public function setRiddle(?Riddle $riddle): static
    {
        $this->riddle = $riddle;

        return $this;
    }
}
