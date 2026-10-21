<?php

namespace App\Entity;

use App\Enum\clanJoinModeEnum;
use App\Enum\clanRoleEnum;
use App\Repository\ClanRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ClanRepository::class)]
#[UniqueEntity(fields: ['clanName'], message: 'Ce nom de clan est déjà pris.')]
#[UniqueEntity(fields: ['clanInviteCode'], message: 'Ce code d\'invitation est déjà utilisé.')]
class Clan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80, unique: true)]
    #[Assert\NotBlank(message: 'Le nom du clan est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 80,
        minMessage: 'Le nom doit faire au moins 3 caractères.'
    )]
    private ?string $clanName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $clanDescription = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $clanCreatedAt = null;

    #[ORM\Column(type: 'string', enumType: clanJoinModeEnum::class)]
    #[Assert\NotNull(message: 'Le mode d\'entrée du clan est obligatoire.')]
    private ?clanJoinModeEnum $clanJoinMode = null;

    #[ORM\Column(length: 20, unique: true, nullable: true)]
    #[Assert\Length(max: 20)]
    private ?string $clanInviteCode = null;

    /**
     * @var Collection<int, JoinClan>
     */
    #[ORM\OneToMany(targetEntity: JoinClan::class, mappedBy: 'clan', orphanRemoval: true)]
    private Collection $joinClans;

    public function __construct()
    {
        $this->joinClans = new ArrayCollection();
        $this->clanCreatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getClanName(): ?string
    {
        return $this->clanName;
    }

    public function setClanName(string $clanName): static
    {
        $this->clanName = $clanName;

        return $this;
    }

    public function getClanDescription(): ?string
    {
        return $this->clanDescription;
    }

    public function setClanDescription(?string $clanDescription): static
    {
        $this->clanDescription = $clanDescription;

        return $this;
    }

    public function getClanCreatedAt(): ?\DateTimeImmutable
    {
        return $this->clanCreatedAt;
    }

    public function setClanCreatedAt(\DateTimeImmutable $clanCreatedAt): static
    {
        $this->clanCreatedAt = $clanCreatedAt;

        return $this;
    }

    public function getClanJoinMode(): ?clanJoinModeEnum
    {
        return $this->clanJoinMode;
    }

    public function setClanJoinMode(clanJoinModeEnum $clanJoinMode): static
    {
        $this->clanJoinMode = $clanJoinMode;

        return $this;
    }

    public function getClanInviteCode(): ?string
    {
        return $this->clanInviteCode;
    }

    public function setClanInviteCode(?string $clanInviteCode): static
    {
        $this->clanInviteCode = $clanInviteCode;

        return $this;
    }

    /**
     * @return Collection<int, JoinClan>
     */
    public function getJoinClans(): Collection
    {
        return $this->joinClans;
    }

    public function addJoinClan(JoinClan $joinClan): static
    {
        if (!$this->joinClans->contains($joinClan)) {
            $this->joinClans->add($joinClan);
            $joinClan->setClan($this);
        }

        return $this;
    }

    public function removeJoinClan(JoinClan $joinClan): static
    {
        if ($this->joinClans->removeElement($joinClan)) {
            if ($joinClan->getClan() === $this) {
                $joinClan->setClan(null);
            }
        }

        return $this;
    }

    public function hasMember(?User $user): bool
    {
        return null !== $this->findJoinClan($user);
    }

    public function isChief(?User $user): bool
    {
        return clanRoleEnum::CLAN_CHIEF === $this->findJoinClan($user)?->getClanRole();
    }

    private function findJoinClan(?User $user): ?JoinClan
    {
        if (null === $user) {
            return null;
        }

        foreach ($this->joinClans as $joinClan) {
            if ($joinClan->getUserRelation()?->getId() === $user->getId()) {
                return $joinClan;
            }
        }

        return null;
    }
}
