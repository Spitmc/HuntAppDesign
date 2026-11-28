<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Dto\ClanJoinInput;
use App\Dto\ClanMemberInput;
use App\Enum\clanJoinModeEnum;
use App\Enum\clanRoleEnum;
use App\Repository\ClanRepository;
use App\Service\ClanScore;
use App\State\ClanCreateProcessor;
use App\State\ClanInviteCodeProcessor;
use App\State\ClanJoinProcessor;
use App\State\ClanKickProcessor;
use App\State\ClanLeaveProcessor;
use App\State\ClanTransferProcessor;
use App\State\ClanUpdateProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ClanRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            security: "is_granted('ROLE_USER')",
            parameters: [
                'clanName' => new QueryParameter(
                    filter: new PartialSearchFilter(),
                    property: 'clanName',
                ),
            ],
        ),
        new Get(security: "is_granted('ROLE_USER')"),
        new Post(security: "is_granted('ROLE_USER')", processor: ClanCreateProcessor::class),
        new Patch(security: "is_granted('ROLE_USER') and object.isChief(user)", processor: ClanUpdateProcessor::class),
        new Delete(security: "is_granted('ROLE_USER') and object.isChief(user)"),
        new Post(
            uriTemplate: '/clans/{id}/join',
            status: 200,
            denormalizationContext: ['groups' => ['clan:join']],
            security: "is_granted('ROLE_USER')",
            input: ClanJoinInput::class,
            name: 'clan_join',
            processor: ClanJoinProcessor::class
        ),
        new Post(
            uriTemplate: '/clans/{id}/leave',
            status: 204,
            security: "is_granted('ROLE_USER')",
            input: false,
            output: false,
            read: true,
            name: 'clan_leave',
            processor: ClanLeaveProcessor::class
        ),
        new Post(
            uriTemplate: '/clans/{id}/transfer',
            status: 200,
            denormalizationContext: ['groups' => ['clan:member']],
            security: "is_granted('ROLE_USER')",
            input: ClanMemberInput::class,
            name: 'clan_transfer',
            processor: ClanTransferProcessor::class
        ),
        new Post(
            uriTemplate: '/clans/{id}/kick',
            status: 204,
            denormalizationContext: ['groups' => ['clan:member']],
            security: "is_granted('ROLE_USER')",
            input: ClanMemberInput::class,
            output: false,
            name: 'clan_kick',
            processor: ClanKickProcessor::class
        ),
        new Post(
            uriTemplate: '/clans/{id}/invite_code',
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: false,
            read: true,
            name: 'clan_invite_code',
            processor: ClanInviteCodeProcessor::class
        ),
    ],
    normalizationContext: ['groups' => ['clan:read']],
    denormalizationContext: ['groups' => ['clan:write']]
)]
#[UniqueEntity(fields: ['clanName'], message: 'Ce nom de clan est déjà pris.')]
#[UniqueEntity(fields: ['clanInviteCode'], message: 'Ce code d\'invitation est déjà utilisé.')]
class Clan
{
    public const int MAX_MEMBERS = 50;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['clan:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 80, unique: true)]
    #[Groups(['clan:read', 'clan:write'])]
    #[Assert\NotBlank(message: 'Le nom du clan est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 80,
        minMessage: 'Le nom doit faire au moins 3 caractères.',
        maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.'
    )]
    private ?string $clanName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['clan:read', 'clan:write'])]
    #[Assert\Length(max: 255, maxMessage: 'La description du clan ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $clanDescription = null;

    #[ORM\Column]
    #[Groups(['clan:read'])]
    private ?\DateTimeImmutable $clanCreatedAt = null;

    #[ORM\Column(type: 'string', enumType: clanJoinModeEnum::class)]
    #[Groups(['clan:read', 'clan:write'])]
    #[Assert\NotNull(message: 'Le mode d\'entrée du clan est obligatoire.')]
    private ?clanJoinModeEnum $clanJoinMode = null;

    #[ORM\Column(length: 20, unique: true, nullable: true)]
    #[Groups(['clan:read'])]
    #[ApiProperty(security: 'object.hasMember(user)')]
    #[Assert\Length(max: 20, maxMessage: 'Le code d\'invitation ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $clanInviteCode = null;

    /**
     * @var Collection<int, JoinClan>
     */
    #[ORM\OneToMany(targetEntity: JoinClan::class, mappedBy: 'clan', fetch: 'EXTRA_LAZY', orphanRemoval: true)]
    private Collection $joinClans;

    /**
     * Runs played in team mode for this clan.
     *
     * @var Collection<int, Run>
     */
    #[ORM\OneToMany(targetEntity: Run::class, mappedBy: 'clan', fetch: 'EXTRA_LAZY')]
    private Collection $runs;

    public function __construct()
    {
        $this->joinClans = new ArrayCollection();
        $this->runs = new ArrayCollection();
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

    /**
     * Gives an invite code to clans joined by invitation, and removes it from open clans.
     */
    public function syncInviteCode(): void
    {
        if (clanJoinModeEnum::CLAN_INVITE !== $this->clanJoinMode) {
            $this->clanInviteCode = null;

            return;
        }

        $this->clanInviteCode ??= self::generateInviteCode();
    }

    public static function generateInviteCode(): string
    {
        return strtoupper(bin2hex(random_bytes(4)));
    }

    #[Groups(['clan:read'])]
    public function getMemberCount(): int
    {
        return $this->joinClans->count();
    }

    /**
     * @return Collection<int, Run>
     */
    public function getRuns(): Collection
    {
        return $this->runs;
    }

    /**
     * General score of the clan: sum of its scores on each hunt played in team mode.
     */
    #[Groups(['clan:read'])]
    public function getScore(): int
    {
        return ClanScore::total($this->runs);
    }

    /**
     * Points brought to the clan by one member.
     */
    public function getMemberScore(User $member): int
    {
        return ClanScore::forMember($this->runs, $member);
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
