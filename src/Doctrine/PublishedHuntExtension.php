<?php

declare(strict_types=1);

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\BelongTo;
use App\Entity\Hunt;
use App\Entity\User;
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
        if (Hunt::class !== $resourceClass || $this->security->isGranted('ROLE_ADMIN')) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $published = $queryNameGenerator->generateParameterName('published');
        $queryBuilder->setParameter($published, huntStatusEnum::HUNT_PUBLISHED);

        $user = $this->security->getUser();
        if (!$user instanceof User || !$this->security->isGranted('ROLE_DESIGNER')) {
            $queryBuilder->andWhere(sprintf('%s.huntStatus = :%s', $alias, $published));

            return;
        }

        $member = $queryNameGenerator->generateJoinAlias('member');
        $designer = $queryNameGenerator->generateParameterName('designer');
        $queryBuilder
            ->andWhere(sprintf(
                '%1$s.huntStatus = :%2$s OR %1$s.participant = :%3$s OR EXISTS (SELECT %4$s.id FROM %5$s %4$s WHERE %4$s.team = %1$s.team AND %4$s.userRelation = :%3$s)',
                $alias,
                $published,
                $designer,
                $member,
                BelongTo::class,
            ))
            ->setParameter($designer, $user);
    }
}
