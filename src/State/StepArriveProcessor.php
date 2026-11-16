<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Run;
use App\Entity\Step;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<Step, Step>
 */
final readonly class StepArriveProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Step
    {
        if (Run::STATUS_ONGOING !== $data->getRun()?->getRunStatus()) {
            throw new UnprocessableEntityHttpException('Cette partie n\'est pas en cours.');
        }

        if (null !== $data->getArrivedAt()) {
            throw new UnprocessableEntityHttpException('Vous avez déjà validé votre arrivée sur cette étape.');
        }

        $data->setArrivedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $data;
    }
}
