<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Enum\teamRolesEnum;
use App\Repository\BelongToRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BelongToRepository::class)]
#[ORM\UniqueConstraint(name: 'unique_user_team', columns: ['user_relation_id', 'team_id'])]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_DESIGNER')"),
        new Get(security: "is_granted('ROLE_DESIGNER')"),
        new Post(security: "is_granted('ROLE_ADMIN')"),
        new Patch(security: "is_granted('ROLE_ADMIN')"),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
    ],
    normalizationContext: ['groups' => ['belong_to:read']],
    denormalizationContext: ['groups' => ['belong_to:write']]
)]
class BelongTo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['belong_to:read'])]
    private ?int $id = null;

    #[ORM\Column(type: 'string', enumType: teamRolesEnum::class)]
    #[Groups(['belong_to:read', 'belong_to:write'])]
    #[Assert\NotNull(message: 'Le rôle dans l\'équipe est obligatoire.')]
    private ?teamRolesEnum $teamRole = null;

    #[ORM\Column]
    #[Groups(['belong_to:read'])]
    private ?\DateTimeImmutable $joinedAt = null;

    #[ORM\Column]
    #[Groups(['belong_to:read', 'belong_to:write'])]
    private ?\DateTimeImmutable $lastReadAt = null;

    #[ORM\ManyToOne(inversedBy: 'belongTos')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['belong_to:read', 'belong_to:write'])]
    #[Assert\NotNull(message: 'L\'utilisateur est obligatoire.')]
    private ?User $userRelation = null;

    #[ORM\ManyToOne(inversedBy: 'belongTos')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['belong_to:read', 'belong_to:write'])]
    #[Assert\NotNull(message: 'L\'équipe est obligatoire.')]
    private ?Team $team = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTeamRole(): ?string
    {
        return $this->teamRole?->value;
    }

    public function setTeamRole(teamRolesEnum $teamRole): static
    {
        $this->teamRole = $teamRole;

        return $this;
    }

    public function getJoinedAt(): ?\DateTimeImmutable
    {
        return $this->joinedAt;
    }

    public function setJoinedAt(\DateTimeImmutable $joinedAt): static
    {
        $this->joinedAt = $joinedAt;

        return $this;
    }

    public function getLastReadAt(): ?\DateTimeImmutable
    {
        return $this->lastReadAt;
    }

    public function setLastReadAt(\DateTimeImmutable $lastReadAt): static
    {
        $this->lastReadAt = $lastReadAt;

        return $this;
    }

    public function getUserRelation(): ?User
    {
        return $this->userRelation;
    }

    public function setUserRelation(?User $userRelation): static
    {
        $this->userRelation = $userRelation;

        return $this;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): static
    {
        $this->team = $team;

        return $this;
    }
}
