<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\ClanJoinInput;
use App\Entity\Clan;
use App\Entity\JoinClan;
use App\Entity\User;
use App\Enum\clanJoinModeEnum;
use App\Enum\clanRoleEnum;
use App\Repository\ClanRepository;
use App\Repository\JoinClanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Adds the connected user to a clan as a member,
 * checking the invite code, the member limit and that the user has no clan yet.
 *
 * @implements ProcessorInterface<ClanJoinInput, Clan>
 */
final readonly class ClanJoinProcessor implements ProcessorInterface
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

        if (null !== $this->joinClanRepository->findOneBy(['userRelation' => $user])) {
            throw new UnprocessableEntityHttpException('Vous faites déjà partie d\'un clan.');
        }

        if ($clan->getMemberCount() >= Clan::MAX_MEMBERS) {
            throw new UnprocessableEntityHttpException('Ce clan est complet.');
        }

        if (clanJoinModeEnum::CLAN_INVITE === $clan->getClanJoinMode()
            && strtoupper((string) $data->clanInviteCode) !== $clan->getClanInviteCode()) {
            throw new UnprocessableEntityHttpException('Le code d\'invitation est incorrect.');
        }

        $member = (new JoinClan())
            ->setUserRelation($user)
            ->setClanRole(clanRoleEnum::CLAN_MEMBER);
        $clan->addJoinClan($member);

        $this->entityManager->persist($member);
        $this->entityManager->flush();

        return $clan;
    }
}
