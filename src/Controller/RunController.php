<?php

namespace App\Controller;

use App\Entity\Run;
use App\Service\ScoreCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[AsController]
final class RunController extends AbstractController
{
    public function finish(Run $data, ScoreCalculator $scoreCalculator): Run
    {
        if (Run::STATUS_ONGOING !== $data->getRunStatus()) {
            throw new BadRequestHttpException('Cette partie est déjà terminée ou abandonnée.');
        }
        foreach ($data->getSteps() as $step) {
            if (null !== $step->getArrivedAt() && null === $step->getSolvedAt()) {
                throw new BadRequestHttpException('Vous ne pouvez pas terminer la partie : toutes les étapes ne sont pas résolues.');
            }
        }
        $data->setRunStatus(Run::STATUS_COMPLETED);
        $data->setRunEndedAt(new \DateTimeImmutable());
        $finalScore = $scoreCalculator->calculateSoloScore($data);
        $data->setFinalScore($finalScore);

        return $data;
    }

    public function abandon(Run $data): Run
    {
        if (Run::STATUS_ONGOING !== $data->getRunStatus()) {
            throw new BadRequestHttpException('Cette partie n\'est pas en cours d\'exécution.');
        }
        $data->setRunStatus(Run::STATUS_ABANDONED);
        $data->setRunEndedAt(new \DateTimeImmutable());
        $data->setFinalScore(0); // Score nul en cas d'abandon pour l'instant

        return $data;
    }
}
