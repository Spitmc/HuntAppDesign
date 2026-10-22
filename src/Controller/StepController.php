<?php

namespace App\Controller;

use App\Entity\Step;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[AsController]
final class StepController extends AbstractController
{
    public function arrive(Step $data): Step
    {
        if (null !== $data->getArrivedAt()) {
            throw new BadRequestHttpException('Vous avez déjà validé votre arrivée sur cette étape.');
        }
        $data->setArrivedAt(new \DateTimeImmutable());

        return $data;
    }

    public function solve(Step $data): Step
    {
        if (null === $data->getArrivedAt()) {
            throw new BadRequestHttpException('Vous devez d\'abord valider votre arrivée avant de résoudre l\'énigme.');
        }
        if (null !== $data->getSolvedAt()) {
            throw new BadRequestHttpException('Cette étape a déjà été résolue.');
        }
        $data->setSolvedAt(new \DateTimeImmutable());

        return $data;
    }
}
