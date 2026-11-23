<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\PrivateMessageInput;
use App\Entity\PrivateMessage;
use App\Entity\User;
use App\Repository\BeFriendRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<PrivateMessageInput, PrivateMessage>
 */
final readonly class PrivateMessageProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private UserRepository $userRepository,
        private BeFriendRepository $beFriendRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PrivateMessage
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('The connected user is missing.');
        }

        $receiver = $this->userRepository->find($uriVariables['userId']);
        if (!$receiver instanceof User) {
            throw new NotFoundHttpException('Ce joueur n\'existe pas.');
        }

        if (!$this->beFriendRepository->areFriends($user, $receiver)) {
            throw new AccessDeniedHttpException('Vous ne pouvez écrire qu\'à vos amis.');
        }

        $message = (new PrivateMessage())
            ->setPrivateMessageContent(trim((string) $data->content))
            ->setSender($user)
            ->setReceiver($receiver);

        $this->entityManager->persist($message);
        $this->entityManager->flush();

        return $message;
    }
}
