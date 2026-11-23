<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Doctrine\Orm\Paginator;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\Pagination;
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
        private Pagination $pagination,
    ) {
    }

    /**
     * @return Paginator<PrivateMessage>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Paginator
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('The connected user is missing.');
        }

        $other = $this->userRepository->find($uriVariables['userId']);
        if (!$other instanceof User) {
            throw new NotFoundHttpException('Ce joueur n\'existe pas.');
        }

        return new Paginator($this->privateMessageRepository->paginateConversation(
            $user,
            $other,
            $this->pagination->getOffset($operation, $context),
            $this->pagination->getLimit($operation, $context),
        ));
    }
}
