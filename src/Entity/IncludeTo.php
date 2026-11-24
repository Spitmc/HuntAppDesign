<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\IncludeToRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: IncludeToRepository::class)]
#[ORM\UniqueConstraint(name: 'unique_hunt_riddle', columns: ['hunt_id', 'riddle_id'])]
#[ORM\UniqueConstraint(name: 'unique_hunt_position', columns: ['hunt_id', 'riddle_position'])]
#[UniqueEntity(fields: ['hunt', 'riddle'], message: 'Cette énigme fait déjà partie de la chasse.')]
#[UniqueEntity(fields: ['hunt', 'riddlePosition'], message: 'Cette position est déjà occupée dans la chasse.')]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_DESIGNER')"),
        new Get(security: "is_granted('ROLE_DESIGNER')"),
        new Post(security: "is_granted('ROLE_ADMIN')"),
        new Patch(security: "is_granted('ROLE_ADMIN')"),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
    ],
    normalizationContext: ['groups' => ['include_to:read']],
    denormalizationContext: ['groups' => ['include_to:write']]
)]
class IncludeTo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['include_to:read'])]
    private ?int $id = null;

    #[ORM\Column]
    #[Assert\GreaterThanOrEqual(1, message: 'La position de l\'énigme doit être supérieure ou égale à {{ compared_value }}.')]
    #[Groups(['include_to:read', 'include_to:write'])]
    #[Assert\NotNull(message: 'La position de l\'énigme dans la chasse est obligatoire.')]
    private ?int $riddlePosition = null;

    #[ORM\ManyToOne(inversedBy: 'includeTos')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['include_to:read', 'include_to:write'])]
    #[Assert\NotNull(message: 'La chasse est obligatoire.')]
    private ?Hunt $hunt = null;

    #[ORM\ManyToOne(inversedBy: 'includeTos')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['include_to:read', 'include_to:write'])]
    #[Assert\NotNull(message: 'L\'énigme est obligatoire.')]
    private ?Riddle $riddle = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRiddlePosition(): ?int
    {
        return $this->riddlePosition;
    }

    public function setRiddlePosition(int $riddlePosition): static
    {
        $this->riddlePosition = $riddlePosition;

        return $this;
    }

    public function getHunt(): ?Hunt
    {
        return $this->hunt;
    }

    public function setHunt(?Hunt $hunt): static
    {
        $this->hunt = $hunt;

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
