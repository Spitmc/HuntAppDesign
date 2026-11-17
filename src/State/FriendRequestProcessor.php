<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\FriendRequestInput;
use App\Entity\BeFriend;
use App\Entity\User;
use App\Enum\friendshipStatusEnum;
use App\Repository\BeFriendRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<FriendRequestInput, BeFriend>
 */
final readonly class FriendRequestProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private UserRepository $userRepository,
        private BeFriendRepository $beFriendRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): BeFriend
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('The connected user is missing.');
        }

        $addressee = $this->userRepository->find($data->userId);
        if (!$addressee instanceof User) {
            throw new NotFoundHttpException('Ce joueur n\'existe pas.');
        }

        if ($addressee->getId() === $user->getId()) {
            throw new UnprocessableEntityHttpException('Vous ne pouvez pas vous ajouter vous-même.');
        }

        $received = $this->beFriendRepository->findOneBy(['requester' => $addressee, 'addressee' => $user]);
        if (friendshipStatusEnum::PENDING->value === $received?->getFriendshipStatus()) {
            throw new UnprocessableEntityHttpException('Ce joueur vous a déjà envoyé une demande.');
        }

        $sent = $this->beFriendRepository->findOneBy(['requester' => $user, 'addressee' => $addressee]);
        if (friendshipStatusEnum::ACCEPTED->value === $received?->getFriendshipStatus()
            || friendshipStatusEnum::ACCEPTED->value === $sent?->getFriendshipStatus()) {
            throw new UnprocessableEntityHttpException('Vous êtes déjà amis.');
        }

        if (friendshipStatusEnum::PENDING->value === $sent?->getFriendshipStatus()) {
            throw new UnprocessableEntityHttpException('Vous avez déjà envoyé une demande à ce joueur.');
        }

        $request = ($sent ?? (new BeFriend())->setRequester($user)->setAddressee($addressee))
            ->setFriendshipStatus(friendshipStatusEnum::PENDING)
            ->setRequestedAt(new \DateTimeImmutable())
            ->setRespondedAt(null);

        $this->entityManager->persist($request);
        $this->entityManager->flush();

        return $request;
    }
}
