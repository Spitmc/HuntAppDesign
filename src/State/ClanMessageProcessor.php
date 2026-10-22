<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\ClanMessageInput;
use App\Entity\Clan;
use App\Entity\Message;
use App\Entity\User;
use App\Repository\ClanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Posts a message in the clan, sent by the connected user.
 *
 * @implements ProcessorInterface<ClanMessageInput, Message>
 */
final readonly class ClanMessageProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private ClanRepository $clanRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Message
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('The connected user is missing.');
        }

        $clan = $this->clanRepository->find($uriVariables['clanId']);
        if (!$clan instanceof Clan) {
            throw new NotFoundHttpException('Ce clan n\'existe pas.');
        }

        $message = (new Message())
            ->setMessageContent(trim((string) $data->messageContent))
            ->setSendAt(new \DateTimeImmutable())
            ->setSender($user)
            ->setClan($clan);

        $this->entityManager->persist($message);
        $this->entityManager->flush();

        return $message;
    }
}
