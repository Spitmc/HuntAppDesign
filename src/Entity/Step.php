<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Dto\CurrentStepOutput;
use App\Dto\StepAnswerInput;
use App\Dto\StepAnswerOutput;
use App\Repository\StepRepository;
use App\State\CurrentStepProvider;
use App\State\StepAnswerProcessor;
use App\State\StepArriveProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: StepRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Get(security: "is_granted('ROLE_ADMIN') or object.getRun().isPlayedBy(user)"),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
        new Get(
            uriTemplate: '/runs/{runId}/current_step',
            uriVariables: [
                'runId' => new Link(fromClass: Run::class, toProperty: 'run', security: 'run.isPlayedBy(user)'),
            ],
            normalizationContext: ['groups' => []],
            output: CurrentStepOutput::class,
            provider: CurrentStepProvider::class,
            name: 'step_current'
        ),
        new Post(
            uriTemplate: '/steps/{id}/answer',
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: StepAnswerInput::class,
            output: StepAnswerOutput::class,
            denormalizationContext: ['groups' => ['step:answer']],
            normalizationContext: ['groups' => []],
            processor: StepAnswerProcessor::class,
            name: 'step_answer'
        ),
        new Patch(
            uriTemplate: '/steps/{id}/arrive',
            security: 'object.getRun().isPlayedBy(user)',
            input: false,
            processor: StepArriveProcessor::class,
            name: 'step_arrive'
        ),
        new Patch(
            uriTemplate: '/steps/{id}/solve',
            controller: 'App\Controller\StepController::solve',
            name: 'step_solve'
        ),
    ],
    normalizationContext: ['groups' => ['step:read']]
)]
class Step
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['step:read'])]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['step:read'])]
    private ?\DateTimeImmutable $arrivedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['step:read'])]
    private ?\DateTimeImmutable $solvedAt = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    #[Groups(['step:read'])]
    private ?int $attemptCount = null;

    #[ORM\ManyToOne(inversedBy: 'steps')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['step:read'])]
    private ?Run $run = null;

    #[ORM\ManyToOne(inversedBy: 'steps')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    #[Groups(['step:read'])]
    private ?Riddle $riddle = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArrivedAt(): ?\DateTimeImmutable
    {
        return $this->arrivedAt;
    }

    public function setArrivedAt(?\DateTimeImmutable $arrivedAt): static
    {
        $this->arrivedAt = $arrivedAt;

        return $this;
    }

    public function getSolvedAt(): ?\DateTimeImmutable
    {
        return $this->solvedAt;
    }

    public function setSolvedAt(?\DateTimeImmutable $solvedAt): static
    {
        $this->solvedAt = $solvedAt;

        return $this;
    }

    public function getAttemptCount(): ?int
    {
        return $this->attemptCount;
    }

    public function setAttemptCount(int $attemptCount): static
    {
        $this->attemptCount = $attemptCount;

        return $this;
    }

    public function getRun(): ?Run
    {
        return $this->run;
    }

    public function setRun(?Run $run): static
    {
        $this->run = $run;

        return $this;
    }

    public function getRiddle(): ?Riddle
    {
        return $this->riddle;
    }

    public function setRiddle(?Riddle $riddle): static
    {
        $this->riddle = $riddle;

        return $this;
    }
}
