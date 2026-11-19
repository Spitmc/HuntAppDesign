<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\PrivateMessage;
use App\Entity\User;
use App\Repository\PrivateMessageRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProviderInterface<PrivateMessage>
 */
final readonly class PrivateConversationProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private UserRepository $userRepository,
        private PrivateMessageRepository $privateMessageRepository,
    ) {
    }

    /**
     * @return list<PrivateMessage>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('The connected user is missing.');
        }

        $other = $this->userRepository->find($uriVariables['userId']);
        if (!$other instanceof User) {
            throw new NotFoundHttpException('Ce joueur n\'existe pas.');
        }

        return $this->privateMessageRepository->findConversation($user, $other);
    }
}
