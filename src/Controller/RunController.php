<?php

namespace App\Controller;

use App\Entity\Run;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[AsController]
class RunController extends AbstractController
{
    public function finish(Run $data): Run
    {
        if ('ONGOING' !== $data->getRunStatus()) {
            throw new BadRequestHttpException('Cette partie est déjà terminée ou abandonnée.');
        }

        $data->setRunStatus('COMPLETED');
        $data->setRunEndedAt(new \DateTimeImmutable());
        $data->setFinalScore(1500);

        return $data;
    }

    public function abandon(Run $data): Run
    {
        if ('ONGOING' !== $data->getRunStatus()) {
            throw new BadRequestHttpException('Cette partie n\'est pas en cours d\'exécution.');
        }

        $data->setRunStatus('ABANDONED');
        $data->setRunEndedAt(new \DateTimeImmutable());
        $data->setFinalScore(0);

        return $data;
    }
}
