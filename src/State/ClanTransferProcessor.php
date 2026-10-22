<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\ClanMemberInput;
use App\Entity\Clan;
use App\Entity\User;
use App\Enum\clanRoleEnum;
use App\Repository\ClanRepository;
use App\Repository\JoinClanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Hands the clan over to one of its members:
 * the member becomes the chief and the old chief becomes a member.
 *
 * @implements ProcessorInterface<ClanMemberInput, Clan>
 */
final readonly class ClanTransferProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private ClanRepository $clanRepository,
        private JoinClanRepository $joinClanRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Clan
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
            throw new AccessDeniedHttpException('Seul le chef peut léguer le clan.');
        }

        if ($data->userId === $user->getId()) {
            throw new UnprocessableEntityHttpException('Vous êtes déjà le chef de ce clan.');
        }

        $newChief = $this->joinClanRepository->findOneBy(['clan' => $clan, 'userRelation' => $data->userId]);
        if (null === $newChief) {
            throw new UnprocessableEntityHttpException('Ce joueur ne fait pas partie du clan.');
        }

        $this->joinClanRepository->findOneBy(['clan' => $clan, 'userRelation' => $user])
            ?->setClanRole(clanRoleEnum::CLAN_MEMBER);
        $newChief->setClanRole(clanRoleEnum::CLAN_CHIEF);

        $this->entityManager->flush();

        return $clan;
    }
}
