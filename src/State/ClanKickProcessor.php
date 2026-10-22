<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\ClanMemberInput;
use App\Entity\Clan;
use App\Entity\User;
use App\Repository\ClanRepository;
use App\Repository\JoinClanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Removes a member from the clan. Only the chief can do it, and not on himself.
 *
 * @implements ProcessorInterface<ClanMemberInput, null>
 */
final readonly class ClanKickProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private ClanRepository $clanRepository,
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

        $clan = $this->clanRepository->find($uriVariables['id']);
        if (!$clan instanceof Clan) {
            throw new NotFoundHttpException('Ce clan n\'existe pas.');
        }

        if (!$clan->isChief($user)) {
            throw new AccessDeniedHttpException('Seul le chef peut exclure un membre.');
        }

        if ($data->userId === $user->getId()) {
            throw new UnprocessableEntityHttpException('Vous ne pouvez pas vous exclure vous-même.');
        }

        $member = $this->joinClanRepository->findOneBy(['clan' => $clan, 'userRelation' => $data->userId]);
        if (null === $member) {
            throw new UnprocessableEntityHttpException('Ce joueur ne fait pas partie du clan.');
        }

        $clan->removeJoinClan($member);
        $this->entityManager->flush();

        return null;
    }
}
