<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Clan;
use App\Entity\JoinClan;
use App\Entity\User;
use App\Enum\clanJoinModeEnum;
use App\Enum\clanRoleEnum;
use App\Repository\JoinClanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Creates a clan,  the connected user becomes its chief,
 * and an invite code is generated when the clan is joined by invitation.
 *
 * @implements ProcessorInterface<Clan, Clan>
 */
final readonly class ClanCreateProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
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

        if (null !== $this->joinClanRepository->findOneBy(['userRelation' => $user])) {
            throw new UnprocessableEntityHttpException('Vous faites déjà partie d\'un clan.');
        }

        $data->setClanInviteCode(
            clanJoinModeEnum::CLAN_INVITE === $data->getClanJoinMode()
                ? strtoupper(bin2hex(random_bytes(4)))
                : null
        );

        $chief = (new JoinClan())
            ->setUserRelation($user)
            ->setClanRole(clanRoleEnum::CLAN_CHIEF);
        $data->addJoinClan($chief);

        $this->entityManager->persist($data);
        $this->entityManager->persist($chief);
        $this->entityManager->flush();

        return $data;
    }
}
