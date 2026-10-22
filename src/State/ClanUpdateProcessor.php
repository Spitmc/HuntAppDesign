<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Clan;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Saves the changes made by the chief,
 * and keeps the invite code in line with the join mode.
 *
 * @implements ProcessorInterface<Clan, Clan>
 */
final readonly class ClanUpdateProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Clan
    {
        $data->syncInviteCode();

        $this->entityManager->flush();

        return $data;
    }
}
