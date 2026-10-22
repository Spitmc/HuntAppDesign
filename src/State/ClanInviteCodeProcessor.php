<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Clan;
use App\Entity\User;
use App\Enum\clanJoinModeEnum;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Gives the clan a new invite code, so the old one stops working.
 *
 * @implements ProcessorInterface<?Clan, Clan>
 */
final readonly class ClanInviteCodeProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Clan
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('The connected user is missing.');
        }

        if (!$data instanceof Clan) {
            throw new NotFoundHttpException('Ce clan n\'existe pas.');
        }

        if (!$data->isChief($user)) {
            throw new AccessDeniedHttpException('Seul le chef peut changer le code d\'invitation.');
        }

        if (clanJoinModeEnum::CLAN_INVITE !== $data->getClanJoinMode()) {
            throw new UnprocessableEntityHttpException('Ce clan n\'utilise pas de code d\'invitation.');
        }

        $data->setClanInviteCode(Clan::generateInviteCode());
        $this->entityManager->flush();

        return $data;
    }
}
