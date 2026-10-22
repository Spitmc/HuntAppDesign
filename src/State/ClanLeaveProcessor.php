<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Clan;
use App\Entity\User;
use App\Repository\JoinClanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Removes the connected user from the clan.
 * The chief can only leave when alone, and the clan is then deleted.
 *
 * @implements ProcessorInterface<?Clan, null>
 */
final readonly class ClanLeaveProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private JoinClanRepository $joinClanRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('The connected user is missing.');
        }

        if (!$data instanceof Clan) {
            throw new NotFoundHttpException('Ce clan n\'existe pas.');
        }

        if (!$data->hasMember($user)) {
            throw new AccessDeniedHttpException('Vous ne faites pas partie de ce clan.');
        }

        if ($data->isChief($user)) {
            if ($data->getMemberCount() > 1) {
                throw new UnprocessableEntityHttpException('Le chef doit léguer le clan avant de le quitter.');
            }

            $this->entityManager->remove($data);
            $this->entityManager->flush();

            return null;
        }

        $membership = $this->joinClanRepository->findOneBy(['userRelation' => $user, 'clan' => $data]);
        if (null !== $membership) {
            $data->removeJoinClan($membership);
            $this->entityManager->flush();
        }

        return null;
    }
}
