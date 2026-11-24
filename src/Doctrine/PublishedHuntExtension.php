<?php

declare(strict_types=1);

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Hunt;
use App\Enum\huntStatusEnum;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

final readonly class PublishedHuntExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    public function __construct(
        private Security $security,
    ) {
    }

    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $this->onlyPublished($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    /**
     * @param array<string, mixed> $identifiers
     */
    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, array $identifiers, ?Operation $operation = null, array $context = []): void
    {
        $this->onlyPublished($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    private function onlyPublished(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass): void
    {
        if (Hunt::class !== $resourceClass || $this->security->isGranted('ROLE_DESIGNER')) {
            return;
        }

        $parameter = $queryNameGenerator->generateParameterName('published');
        $queryBuilder
            ->andWhere(sprintf('%s.huntStatus = :%s', $queryBuilder->getRootAliases()[0], $parameter))
            ->setParameter($parameter, huntStatusEnum::HUNT_PUBLISHED);
    }
}
