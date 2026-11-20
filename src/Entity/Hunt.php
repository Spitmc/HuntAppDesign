<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\QueryParameter;
use App\Enum\difficultyEnum;
use App\Enum\huntStatusEnum;
use App\Repository\HuntRepository;
use App\State\HuntCreateProcessor;
use App\State\HuntDeleteProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: HuntRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            parameters: [
                'huntStatus' => new QueryParameter(
                    filter: new ExactFilter(),
                    property: 'huntStatus',
                ),
            ],
        ),
        new Get(),
        new Post(security: "is_granted('ROLE_USER')", processor: HuntCreateProcessor::class),
        new Put(security: "is_granted('ROLE_ADMIN') or object.isManagedBy(user)"),
        new Patch(security: "is_granted('ROLE_ADMIN') or object.isManagedBy(user)"),
        new Delete(security: "is_granted('ROLE_ADMIN')", processor: HuntDeleteProcessor::class),
    ],
    normalizationContext: ['groups' => ['hunt:read']],
    denormalizationContext: ['groups' => ['hunt:write']]
)]
class Hunt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['hunt:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Groups(['hunt:read', 'hunt:write'])]
    #[Assert\NotBlank(message: 'Le titre de la chasse est obligatoire.')]
    #[Assert\Length(max: 120, maxMessage: 'Le titre de la chasse ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $huntTitle = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['hunt:read', 'hunt:write'])]
    #[Assert\Length(max: 255, maxMessage: 'La description de la chasse ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $huntDescription = null;

    // Not writable through the API: status changes go through the publish/unpublish/archive routes,
    // which check ownership and ongoing runs.
    #[ORM\Column(type: 'string', enumType: huntStatusEnum::class)]
    #[Groups(['hunt:read'])]
    private ?huntStatusEnum $huntStatus = huntStatusEnum::HUNT_DRAFT;

    #[ORM\Column]
    #[Groups(['hunt:read'])]
    private ?\DateTimeImmutable $huntCreatedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['hunt:read'])]
    private ?\DateTimeImmutable $huntPublishedAt = null;

    #[ORM\Column]
    #[Groups(['hunt:read', 'hunt:write'])]
    #[Assert\Positive(message: 'La durée estimée de la chasse doit être supérieure à 0.')]
    #[Assert\NotBlank(message: 'La durée estimée de la chasse est obligatoire.')]
    private ?int $huntEstimatedMinutes = null;

    #[ORM\Column(type: 'string', enumType: difficultyEnum::class)]
    #[Groups(['hunt:read', 'hunt:write'])]
    #[Assert\NotNull(message: 'La difficulté de la chasse est obligatoire.')]
    private ?difficultyEnum $difficultyLevel = null;

    #[ORM\Column(type: Types::BLOB, nullable: true)]
    #[Groups(['hunt:write'])]
    private mixed $coverImage = null;

    /**
     * @var Collection<int, IncludeTo>
     */
    #[ORM\OneToMany(targetEntity: IncludeTo::class, mappedBy: 'hunt')]
    private Collection $includeTos;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'hunts', cascade: ['persist'])]
    private ?User $participant = null;

    #[ORM\ManyToOne(targetEntity: Team::class, inversedBy: 'hunts', cascade: ['persist'])]
    private ?Team $team = null;

    #[ORM\ManyToOne(targetEntity: Location::class, inversedBy: 'hunts', cascade: ['persist'])]
    private ?Location $location = null;

    /**
     * @var Collection<int, Run>
     */
    #[ORM\OneToMany(targetEntity: Run::class, mappedBy: 'hunt')]
    private Collection $runs;

    /**
     * @var Collection<int, Riddle>
     */
    #[ORM\OneToMany(targetEntity: Riddle::class, mappedBy: 'hunt', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Assert\Valid]
    private Collection $riddles;

    public function __construct()
    {
        $this->includeTos = new ArrayCollection();
        $this->runs = new ArrayCollection();
        $this->riddles = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHuntTitle(): ?string
    {
        return $this->huntTitle;
    }

    public function setHuntTitle(string $huntTitle): static
    {
        $this->huntTitle = $huntTitle;

        return $this;
    }

    public function getHuntDescription(): ?string
    {
        return $this->huntDescription;
    }

    public function setHuntDescription(?string $huntDescription): static
    {
        $this->huntDescription = $huntDescription;

        return $this;
    }

    public function getHuntStatus(): ?huntStatusEnum
    {
        return $this->huntStatus;
    }

    public function setHuntStatus(huntStatusEnum $huntStatus): static
    {
        $this->huntStatus = $huntStatus;

        if (huntStatusEnum::HUNT_DRAFT === $huntStatus) {
            $this->huntPublishedAt = null;
        } elseif (huntStatusEnum::HUNT_PUBLISHED === $huntStatus && null === $this->huntPublishedAt) {
            $this->huntPublishedAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function getHuntCreatedAt(): ?\DateTimeImmutable
    {
        return $this->huntCreatedAt;
    }

    public function setHuntCreatedAt(\DateTimeImmutable $huntCreatedAt): static
    {
        $this->huntCreatedAt = $huntCreatedAt;

        return $this;
    }

    public function getHuntPublishedAt(): ?\DateTimeImmutable
    {
        return $this->huntPublishedAt;
    }

    public function setHuntPublishedAt(?\DateTimeImmutable $huntPublishedAt): static
    {
        $this->huntPublishedAt = $huntPublishedAt;

        return $this;
    }

    public function getHuntEstimatedMinutes(): ?int
    {
        return $this->huntEstimatedMinutes;
    }

    public function setHuntEstimatedMinutes(int $huntEstimatedMinutes): static
    {
        $this->huntEstimatedMinutes = $huntEstimatedMinutes;

        return $this;
    }

    public function getDifficultyLevel(): ?difficultyEnum
    {
        return $this->difficultyLevel;
    }

    public function setDifficultyLevel(difficultyEnum $difficultyLevel): static
    {
        $this->difficultyLevel = $difficultyLevel;

        return $this;
    }

    public function getCoverImage(): mixed
    {
        return $this->coverImage;
    }

    public function setCoverImage(mixed $coverImage): static
    {
        $this->coverImage = $coverImage;

        return $this;
    }

    #[Groups(['hunt:read'])]
    public function getCoverImageDataUri(): ?string
    {
        if (null === $this->coverImage || '' === $this->coverImage) {
            return null;
        }

        $binary = $this->coverImage;
        if (is_resource($binary)) {
            if (0 !== ftell($binary)) {
                rewind($binary);
            }
            $binary = stream_get_contents($binary);
        }

        if (false === $binary || '' === $binary) {
            return null;
        }

        $imageInfo = @getimagesizefromstring((string) $binary);
        $mimeType = $imageInfo['mime'] ?? 'image/jpeg';

        return 'data:'.$mimeType.';base64,'.base64_encode((string) $binary);
    }

    /**
     * @return Collection<int, IncludeTo>
     */
    public function getIncludeTos(): Collection
    {
        return $this->includeTos;
    }

    public function addIncludeTo(IncludeTo $includeTo): static
    {
        if (!$this->includeTos->contains($includeTo)) {
            $this->includeTos->add($includeTo);
            $includeTo->setHunt($this);
        }

        return $this;
    }

    public function removeIncludeTo(IncludeTo $includeTo): static
    {
        if ($this->includeTos->removeElement($includeTo)) {
            // set the owning side to null (unless already changed)
            if ($includeTo->getHunt() === $this) {
                $includeTo->setHunt(null);
            }
        }

        return $this;
    }

    public function getParticipant(): ?User
    {
        return $this->participant;
    }

    public function setParticipant(?User $participant): static
    {
        $this->participant = $participant;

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

    public function getLocation(): ?Location
    {
        return $this->location;
    }

    public function setLocation(?Location $location): static
    {
        $this->location = $location;

        return $this;
    }

    /**
     * @return Collection<int, Run>
     */
    public function getRuns(): Collection
    {
        return $this->runs;
    }

    public function addRun(Run $run): static
    {
        if (!$this->runs->contains($run)) {
            $this->runs->add($run);
            $run->setHunt($this);
        }

        return $this;
    }

    public function removeRun(Run $run): static
    {
        if ($this->runs->removeElement($run)) {
            // set the owning side to null (unless already changed)
            if ($run->getHunt() === $this) {
                $run->setHunt(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Riddle>
     */
    public function getRiddles(): Collection
    {
        $positions = [];
        foreach ($this->includeTos as $includeTo) {
            $positions[$includeTo->getRiddle()?->getId()] = $includeTo->getRiddlePosition();
        }

        $riddles = $this->riddles->toArray();
        usort($riddles, fn (Riddle $a, Riddle $b) => ($positions[$a->getId()] ?? PHP_INT_MAX) <=> ($positions[$b->getId()] ?? PHP_INT_MAX));

        return new ArrayCollection($riddles);
    }

    public function addRiddle(Riddle $riddle): static
    {
        if (!$this->riddles->contains($riddle)) {
            $this->riddles->add($riddle);
            $riddle->setHunt($this);
        }

        return $this;
    }

    public function removeRiddle(Riddle $riddle): static
    {
        if ($this->riddles->removeElement($riddle)) {
            // set the owning side to null (unless already changed)
            if ($riddle->getHunt() === $this) {
                $riddle->setHunt(null);
            }
        }

        return $this;
    }

    /**
     * Same rule as HuntRepository::findByUserAndId(): the creator or a member of the hunt's team.
     */
    public function isManagedBy(?User $user): bool
    {
        if (null === $user) {
            return false;
        }

        if (self::isSameUser($this->participant, $user)) {
            return true;
        }

        foreach ($this->team?->getBelongTos() ?? [] as $belongTo) {
            if (self::isSameUser($belongTo->getUserRelation(), $user)) {
                return true;
            }
        }

        return false;
    }

    private static function isSameUser(?User $a, User $b): bool
    {
        return null !== $a && ($a === $b || (null !== $a->getId() && $a->getId() === $b->getId()));
    }
}
