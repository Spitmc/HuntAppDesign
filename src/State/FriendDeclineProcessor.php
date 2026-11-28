<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\BeFriend;
use App\Enum\friendshipStatusEnum;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<BeFriend, BeFriend>
 */
final readonly class FriendDeclineProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): BeFriend
    {
        if (friendshipStatusEnum::PENDING->value !== $data->getFriendshipStatus()) {
            throw new UnprocessableEntityHttpException('Cette demande d\'ami a déjà été traitée.');
        }

        $data->setFriendshipStatus(friendshipStatusEnum::REFUSED);
        $data->setRespondedAt(new \DateTimeImmutable());

        $this->entityManager->flush();

        return $data;
    }
}
