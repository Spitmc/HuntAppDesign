<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use App\Repository\RunRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RunRepository::class)]
#[ApiResource]
class Run
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $runStartedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $runEndedAt = null;

    #[ORM\Column(length: 20)]
    private ?string $runStatus = null;

    #[ORM\Column(nullable: true)]
    private ?int $finalScore = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRunStartedAt(): ?\DateTimeImmutable
    {
        return $this->runStartedAt;
    }

    public function setRunStartedAt(\DateTimeImmutable $runStartedAt): static
    {
        $this->runStartedAt = $runStartedAt;

        return $this;
    }

    public function getRunEndedAt(): ?\DateTimeImmutable
    {
        return $this->runEndedAt;
    }

    public function setRunEndedAt(?\DateTimeImmutable $runEndedAt): static
    {
        $this->runEndedAt = $runEndedAt;

        return $this;
    }

    public function getRunStatus(): ?string
    {
        return $this->runStatus;
    }

    public function setRunStatus(string $runStatus): static
    {
        $this->runStatus = $runStatus;

        return $this;
    }

    public function getFinalScore(): ?int
    {
        return $this->finalScore;
    }

    public function setFinalScore(?int $finalScore): static
    {
        $this->finalScore = $finalScore;

        return $this;
    }
}
