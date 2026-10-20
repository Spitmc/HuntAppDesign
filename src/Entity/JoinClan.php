<?php

namespace App\Entity;

use App\Enum\clanRoleEnum;
use App\Repository\JoinClanRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: JoinClanRepository::class)]
#[ORM\UniqueConstraint(name: 'unique_clan_user', columns: ['user_relation_id'])]
#[UniqueEntity(fields: ['userRelation'], message: 'Ce joueur fait déjà partie d\'un clan.')]
class JoinClan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'string', enumType: clanRoleEnum::class)]
    #[Assert\NotNull(message: 'Le rôle dans le clan est obligatoire.')]
    private ?clanRoleEnum $clanRole = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $clanJoinedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $clanLastReadAt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'L\'utilisateur est obligatoire.')]
    private ?User $userRelation = null;

    #[ORM\ManyToOne(inversedBy: 'joinClans')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'Le clan est obligatoire.')]
    private ?Clan $clan = null;

    public function __construct()
    {
        $this->clanJoinedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getClanRole(): ?clanRoleEnum
    {
        return $this->clanRole;
    }

    public function setClanRole(clanRoleEnum $clanRole): static
    {
        $this->clanRole = $clanRole;

        return $this;
    }

    public function getClanJoinedAt(): ?\DateTimeImmutable
    {
        return $this->clanJoinedAt;
    }

    public function setClanJoinedAt(\DateTimeImmutable $clanJoinedAt): static
    {
        $this->clanJoinedAt = $clanJoinedAt;

        return $this;
    }

    public function getClanLastReadAt(): ?\DateTimeImmutable
    {
        return $this->clanLastReadAt;
    }

    public function setClanLastReadAt(?\DateTimeImmutable $clanLastReadAt): static
    {
        $this->clanLastReadAt = $clanLastReadAt;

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

    public function getClan(): ?Clan
    {
        return $this->clan;
    }

    public function setClan(?Clan $clan): static
    {
        $this->clan = $clan;

        return $this;
    }
}
