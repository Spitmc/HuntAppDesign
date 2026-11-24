<?php

namespace App\Repository;

use App\Entity\Hunt;
use App\Entity\Run;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Run>
 */
class RunRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Run::class);
    }

    /**
     * Best completed score of each player on each hunt.
     *
     * @return list<array{id: int|string, name: string, score: int|string|null}>
     */
    public function findBestPlayerScores(?Hunt $hunt = null): array
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->select('IDENTITY(r.player) AS id', 'u.userNickname AS name', 'MAX(r.finalScore) AS score')
            ->join('r.player', 'u')
            ->where('r.runStatus = :status')
            ->setParameter('status', Run::STATUS_COMPLETED)
            ->groupBy('r.player', 'u.userNickname', 'r.hunt');

        /** @var list<array{id: int|string, name: string, score: int|string|null}> $rows */
        $rows = $this->filterByHunt($queryBuilder, $hunt)->getQuery()->getArrayResult();

        return $rows;
    }

    /**
     * Best completed score of each player on each hunt, for the runs played on behalf of a clan.
     *
     * @return list<array{id: int|string, name: string, huntId: int|string, score: int|string}>
     */
    public function findBestClanScores(?Hunt $hunt = null): array
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->select('IDENTITY(r.clan) AS id', 'c.clanName AS name', 'IDENTITY(r.hunt) AS huntId', 'MAX(r.finalScore) AS score')
            ->join('r.clan', 'c')
            ->where('r.runStatus = :status')
            ->andWhere('r.finalScore IS NOT NULL')
            ->setParameter('status', Run::STATUS_COMPLETED)
            ->groupBy('r.clan', 'c.clanName', 'r.player', 'r.hunt');

        /** @var list<array{id: int|string, name: string, huntId: int|string, score: int|string}> $rows */
        $rows = $this->filterByHunt($queryBuilder, $hunt)->getQuery()->getArrayResult();

        return $rows;
    }

    private function filterByHunt(QueryBuilder $queryBuilder, ?Hunt $hunt): QueryBuilder
    {
        if (null !== $hunt) {
            $queryBuilder->andWhere('r.hunt = :hunt')->setParameter('hunt', $hunt);
        }

        return $queryBuilder;
    }
}
