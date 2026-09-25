<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use App\Enum\difficultyEnum;
use App\Enum\huntStatusEnum;
use App\Repository\HuntRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HuntRepository::class)]
#[ApiResource]
class Hunt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private ?string $huntTitle = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $huntDescription = null;

    #[ORM\Column(type: 'string', enumType: huntStatusEnum::class)]
    private ?huntStatusEnum $huntStatus = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $huntCreatedAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $huntPublishedAt = null;

    #[ORM\Column]
    private ?int $huntEstimatedMinutes = null;

    #[ORM\Column(type: 'string', nullable: true, enumType: difficultyEnum::class)]
    private ?difficultyEnum $difficultyLevel = null;

    #[ORM\Column(type: Types::BLOB, nullable: true)]
    private mixed $coverImage = null;

    /**
     * @var Collection<int, IncludeTo>
     */
    #[ORM\OneToMany(targetEntity: IncludeTo::class, mappedBy: 'hunt')]
    private Collection $includeTos;

    public function __construct()
    {
        $this->includeTos = new ArrayCollection();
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

    public function getHuntStatus(): string
    {
        return $this->huntStatus?->value;
    }

    public function setHuntStatus(huntStatusEnum $huntStatus): static
    {
        $this->huntStatus = $huntStatus;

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

    public function setHuntPublishedAt(\DateTimeImmutable $huntPublishedAt): static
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

    public function getDifficultyLevel(): string
    {
        return $this->difficultyLevel->value;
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
}
