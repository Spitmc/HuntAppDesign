<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Dto\CurrentStepOutput;
use App\Entity\Choice;
use App\Entity\Run;
use App\Repository\IncludeToRepository;
use App\Repository\RunRepository;
use App\Repository\StepRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProviderInterface<CurrentStepOutput>
 */
final readonly class CurrentStepProvider implements ProviderInterface
{
    public function __construct(
        private RunRepository $runRepository,
        private StepRepository $stepRepository,
        private IncludeToRepository $includeToRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): CurrentStepOutput
    {
        $run = $this->runRepository->find($uriVariables['runId']);
        if (!$run instanceof Run || Run::STATUS_ONGOING !== $run->getRunStatus()) {
            throw new NotFoundHttpException('Aucune énigme en cours.');
        }

        $step = $this->stepRepository->findOneBy(['run' => $run, 'solvedAt' => null]);
        $riddle = $step?->getRiddle();
        if (null === $riddle) {
            throw new NotFoundHttpException('Aucune énigme en cours.');
        }

        $choices = $riddle->getChoices()->toArray();
        usort($choices, static fn (Choice $a, Choice $b): int => $a->getChoicePosition() <=> $b->getChoicePosition());

        $output = new CurrentStepOutput();
        $output->stepId = $step->getId();
        $output->position = $run->getSteps()->count();
        $output->total = $this->includeToRepository->count(['hunt' => $run->getHunt()]);
        $output->arrivedAt = $step->getArrivedAt();
        $output->attemptCount = (int) $step->getAttemptCount();
        $output->riddleTitle = $riddle->getRiddleTitle();
        $output->riddleStatement = $riddle->getRiddleStatement();
        $output->riddleHint = $riddle->getRiddleHint();
        $output->riddleType = $riddle->getRiddleType();
        $output->riddlePoints = $riddle->getRiddlePoints();
        $output->riddleEstimatedMinutes = $riddle->getRiddleEstimatedMinutes();
        $output->toleranceRadiusMeters = $riddle->getToleranceRadiusMeters();
        $output->location = null === $riddle->getLocation() ? null : [
            'label' => $riddle->getLocation()->getLocationLabel(),
            'latitude' => $riddle->getLocation()->getLatitude(),
            'longitude' => $riddle->getLocation()->getLongitude(),
        ];
        $output->choices = array_map(
            static fn (Choice $choice): array => ['id' => $choice->getId(), 'label' => $choice->getChoiceLabel()],
            $choices,
        );

        return $output;
    }
}
