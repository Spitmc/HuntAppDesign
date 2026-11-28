<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use App\Enum\clanRoleEnum;
use App\Repository\JoinClanRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: JoinClanRepository::class)]
#[ApiResource(
    uriTemplate: '/clans/{clanId}/members',
    operations: [
        new GetCollection(
            paginationEnabled: false,
            order: ['clanJoinedAt' => 'ASC'],
            security: "is_granted('ROLE_USER')",
            name: 'clan_members'
        ),
    ],
    uriVariables: [
        'clanId' => new Link(toProperty: 'clan', fromClass: Clan::class),
    ],
    normalizationContext: ['groups' => ['clan_member:read']]
)]
#[ORM\UniqueConstraint(name: 'unique_clan_user', columns: ['user_relation_id'])]
#[UniqueEntity(fields: ['userRelation'], message: 'Ce joueur fait déjà partie d\'un clan.')]
class JoinClan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'string', enumType: clanRoleEnum::class)]
    #[Groups(['clan_member:read'])]
    #[Assert\NotNull(message: 'Le rôle dans le clan est obligatoire.')]
    private ?clanRoleEnum $clanRole = null;

    #[ORM\Column]
    #[Groups(['clan_member:read'])]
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

    #[Groups(['clan_member:read'])]
    public function getUserId(): ?int
    {
        return $this->userRelation?->getId();
    }

    #[Groups(['clan_member:read'])]
    public function getUserNickname(): ?string
    {
        return $this->userRelation?->getUserNickname();
    }

    #[Groups(['clan_member:read'])]
    public function getScore(): int
    {
        if (null === $this->clan || null === $this->userRelation) {
            return 0;
        }

        return $this->clan->getMemberScore($this->userRelation);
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
