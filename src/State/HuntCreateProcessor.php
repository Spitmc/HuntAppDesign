<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Hunt;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Fills the server-side fields of a hunt created through the API, like HuntController::create() does:
 * the connected user owns it, it starts as a draft and gets its creation date.
 *
 * @implements ProcessorInterface<Hunt, mixed>
 */
final readonly class HuntCreateProcessor implements ProcessorInterface
{
    /**
     * @param ProcessorInterface<Hunt, mixed> $persistProcessor
     */
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('The connected user is missing.');
        }

        $data->setParticipant($user);
        $data->setHuntStatus(huntStatusEnum::HUNT_DRAFT);
        $data->setHuntCreatedAt(new \DateTimeImmutable());

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
