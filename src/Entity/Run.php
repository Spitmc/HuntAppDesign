<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\RunRepository;
use App\State\RunAbandonProcessor;
use App\State\RunStartProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RunRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Get(security: "is_granted('ROLE_ADMIN') or object.isPlayedBy(user)"),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
        new Post(
            uriTemplate: '/hunts/{huntId}/runs',
            uriVariables: ['huntId' => new Link(toProperty: 'hunt', fromClass: Hunt::class)],
            security: "is_granted('ROLE_USER')",
            input: false,
            read: false,
            name: 'run_start',
            processor: RunStartProcessor::class
        ),
        new Patch(
            uriTemplate: '/runs/{id}/abandon',
            security: 'object.isPlayedBy(user)',
            input: false,
            name: 'run_abandon',
            processor: RunAbandonProcessor::class
        ),
    ],
    normalizationContext: ['groups' => ['run:read']]
)]
class Run
{
    public const string STATUS_ONGOING = 'ONGOING';
    public const string STATUS_COMPLETED = 'COMPLETED';
    public const string STATUS_ABANDONED = 'ABANDONED';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['run:read'])]
    private ?int $id = null;

    #[ORM\Column]
    #[Groups(['run:read'])]
    private ?\DateTimeImmutable $runStartedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['run:read'])]
    private ?\DateTimeImmutable $runEndedAt = null;

    #[ORM\Column(length: 20)]
    #[Groups(['run:read'])]
    private ?string $runStatus = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    #[Groups(['run:read'])]
    private ?int $finalScore = null;

    /**
     * @var Collection<int, Step>
     */
    #[ORM\OneToMany(targetEntity: Step::class, mappedBy: 'run', orphanRemoval: true)]
    #[Groups(['run:read'])]
    private Collection $steps;

    #[ORM\ManyToOne(inversedBy: 'runs')]
    #[Groups(['run:read'])]
    private ?User $player = null;

    #[ORM\ManyToOne(inversedBy: 'runs')]
    #[Groups(['run:read'])]
    private ?Hunt $hunt = null;

    /**
     * Clan of the player when the run was played, kept even if the player leaves the clan.
     */
    #[ORM\ManyToOne(inversedBy: 'runs')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Clan $clan = null;

    public function __construct()
    {
        $this->steps = new ArrayCollection();
    }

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

    /**
     * @return Collection<int, Step>
     */
    public function getSteps(): Collection
    {
        return $this->steps;
    }

    public function addStep(Step $step): static
    {
        if (!$this->steps->contains($step)) {
            $this->steps->add($step);
            $step->setRun($this);
        }

        return $this;
    }

    public function removeStep(Step $step): static
    {
        if ($this->steps->removeElement($step)) {
            if ($step->getRun() === $this) {
                $step->setRun(null);
            }
        }

        return $this;
    }

    public function getPlayer(): ?User
    {
        return $this->player;
    }

    public function setPlayer(?User $player): static
    {
        $this->player = $player;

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

    public function getClan(): ?Clan
    {
        return $this->clan;
    }

    /**
     * A team run counts for the clan score, a solo run does not.
     */
    #[Groups(['run:read'])]
    public function isTeamRun(): bool
    {
        return null !== $this->clan;
    }

    public function setClan(?Clan $clan): static
    {
        $this->clan = $clan;

        return $this;
    }

    public function startStep(Riddle $riddle): Step
    {
        $step = (new Step())
            ->setRiddle($riddle)
            ->setAttemptCount(0)
            ->setArrivedAt(null === $riddle->getLocation() ? new \DateTimeImmutable() : null);
        $this->addStep($step);

        return $step;
    }

    public function isPlayedBy(?User $user): bool
    {
        return null !== $user && $this->player?->getId() === $user->getId();
    }
}
