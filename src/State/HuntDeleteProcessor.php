<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Hunt;
use App\Entity\Run;
use App\Repository\RunRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Refuses to delete a hunt while players still have an ongoing run on it.
 *
 * @implements ProcessorInterface<Hunt, mixed>
 */
final readonly class HuntDeleteProcessor implements ProcessorInterface
{
    /**
     * @param ProcessorInterface<Hunt, mixed> $removeProcessor
     */
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')]
        private ProcessorInterface $removeProcessor,
        private RunRepository $runRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if ($this->runRepository->count(['hunt' => $data, 'runStatus' => Run::STATUS_ONGOING]) > 0) {
            throw new UnprocessableEntityHttpException('Des joueurs ont une partie en cours sur cette chasse, elle ne peut pas être supprimée.');
        }

        return $this->removeProcessor->process($data, $operation, $uriVariables, $context);
    }
}
