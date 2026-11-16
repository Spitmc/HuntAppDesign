<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Run;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Stops an ongoing run, which then scores 0.
 *
 * @implements ProcessorInterface<Run, Run>
 */
final readonly class RunAbandonProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Run
    {
        if (Run::STATUS_ONGOING !== $data->getRunStatus()) {
            throw new UnprocessableEntityHttpException('Cette partie n\'est pas en cours.');
        }

        $data->setRunStatus(Run::STATUS_ABANDONED);
        $data->setRunEndedAt(new \DateTimeImmutable());
        $data->setFinalScore(0);

        $this->entityManager->flush();

        return $data;
    }
}
