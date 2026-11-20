<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\StepAnswerInput;
use App\Dto\StepAnswerOutput;
use App\Entity\Run;
use App\Entity\Step;
use App\Entity\User;
use App\Repository\IncludeToRepository;
use App\Repository\StepRepository;
use App\Service\AnswerChecker;
use App\Service\ScoreCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<StepAnswerInput, StepAnswerOutput>
 */
final readonly class StepAnswerProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private StepRepository $stepRepository,
        private IncludeToRepository $includeToRepository,
        private AnswerChecker $answerChecker,
        private ScoreCalculator $scoreCalculator,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): StepAnswerOutput
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('The connected user is missing.');
        }

        $step = $this->stepRepository->find($uriVariables['id']);
        $run = $step?->getRun();
        $riddle = $step?->getRiddle();
        if (!$step instanceof Step || null === $run || null === $riddle) {
            throw new NotFoundHttpException('Cette étape n\'existe pas.');
        }

        if (!$run->isPlayedBy($user)) {
            throw new AccessDeniedHttpException('Cette partie ne vous appartient pas.');
        }

        if (Run::STATUS_ONGOING !== $run->getRunStatus()) {
            throw new UnprocessableEntityHttpException('Cette partie n\'est pas en cours.');
        }

        if (null !== $step->getSolvedAt()) {
            throw new UnprocessableEntityHttpException('Cette énigme est déjà résolue.');
        }

        if (null === $step->getArrivedAt()) {
            throw new UnprocessableEntityHttpException('Vous devez d\'abord valider votre arrivée sur le lieu.');
        }

        $output = new StepAnswerOutput();

        // Every answer counts as an attempt, the right one included.
        $step->setAttemptCount((int) $step->getAttemptCount() + 1);

        if (!$this->answerChecker->isCorrect($riddle, (string) $data->answer)) {
            $this->entityManager->flush();
            $output->attemptCount = (int) $step->getAttemptCount();

            return $output;
        }

        $step->setSolvedAt(new \DateTimeImmutable());
        $output->correct = true;
        $output->attemptCount = (int) $step->getAttemptCount();

        $nextRiddle = $this->includeToRepository
            ->findBy(['hunt' => $run->getHunt()], ['riddlePosition' => 'ASC'])[$run->getSteps()->count()] ?? null;

        if (null !== $nextRiddle?->getRiddle()) {
            $this->entityManager->persist($run->startStep($nextRiddle->getRiddle()));
        } else {
            $run->setRunStatus(Run::STATUS_COMPLETED);
            $run->setRunEndedAt(new \DateTimeImmutable());
            $run->setFinalScore($this->scoreCalculator->calculateSoloScore($run));
            $output->finished = true;
            $output->finalScore = $run->getFinalScore();
        }

        $this->entityManager->flush();

        return $output;
    }
}
