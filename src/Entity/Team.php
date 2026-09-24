<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use App\Repository\TeamRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TeamRepository::class)]
#[ApiResource]
class Team
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    private ?string $teamName = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $teamDescription = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $teamCreatedAt = null;

    /**
     * @var Collection<int, BelongTo>
     */
    #[ORM\OneToMany(targetEntity: BelongTo::class, mappedBy: 'team')]
    private Collection $belongTos;

    public function __construct()
    {
        $this->belongTos = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTeamName(): ?string
    {
        return $this->teamName;
    }

    public function setTeamName(string $teamName): static
    {
        $this->teamName = $teamName;

        return $this;
    }

    public function getTeamDescription(): ?string
    {
        return $this->teamDescription;
    }

    public function setTeamDescription(?string $teamDescription): static
    {
        $this->teamDescription = $teamDescription;

        return $this;
    }

    public function getTeamCreatedAt(): ?\DateTimeImmutable
    {
        return $this->teamCreatedAt;
    }

    public function setTeamCreatedAt(\DateTimeImmutable $teamCreatedAt): static
    {
        $this->teamCreatedAt = $teamCreatedAt;

        return $this;
    }

    /**
     * @return Collection<int, BelongTo>
     */
    public function getBelongTos(): Collection
    {
        return $this->belongTos;
    }

    public function addBelongTo(BelongTo $belongTo): static
    {
        if (!$this->belongTos->contains($belongTo)) {
            $this->belongTos->add($belongTo);
            $belongTo->setTeam($this);
        }

        return $this;
    }

    public function removeBelongTo(BelongTo $belongTo): static
    {
        if ($this->belongTos->removeElement($belongTo)) {
            // set the owning side to null (unless already changed)
            if ($belongTo->getTeam() === $this) {
                $belongTo->setTeam(null);
            }
        }

        return $this;
    }
}
