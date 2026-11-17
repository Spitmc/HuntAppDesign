<?php

namespace App\Repository;

use App\Entity\Hunt;
use App\Entity\Run;
use App\Entity\User;
use App\Service\ClanScore;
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
     * @return list<array{userId: int|string, nickname: string, score: int|string, completedHunts: int|string}>
     */
    public function findGlobalPlayerRanking(): array
    {
        /** @var list<array{userId: int|string, nickname: string, score: int|string, completedHunts: int|string}> $result */
        $result = $this->createQueryBuilder('r')
            ->select('IDENTITY(r.player) AS userId, u.userNickname AS nickname, COALESCE(SUM(r.finalScore), 0) AS score, COUNT(r.id) AS completedHunts')
            ->join('r.player', 'u')
            ->where('r.runStatus = :status')
            ->setParameter('status', Run::STATUS_COMPLETED)
            ->groupBy('r.player, u.userNickname')
            ->orderBy('score', 'DESC')
            ->addOrderBy('u.userNickname', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return $result;
    }

    /**
     * @return list<Run>
     */
    public function findCompletedByPlayer(User $player): array
    {
        return $this->findBy([
            'player' => $player,
            'runStatus' => Run::STATUS_COMPLETED,
        ]);
    }

    /**
     * @return list<array{id: int|string, name: string, score: int|string}>
     */
    public function findPlayerRankingByHunt(Hunt $hunt): array
    {
        /** @var list<array{id: int|string, name: string, score: int|string}> $result */
        $result = $this->createQueryBuilder('r')
            ->select('IDENTITY(r.player) AS id, u.userNickname AS name, COALESCE(MAX(r.finalScore), 0) AS score')
            ->join('r.player', 'u')
            ->where('r.hunt = :hunt')
            ->andWhere('r.runStatus = :status')
            ->setParameter('hunt', $hunt)
            ->setParameter('status', Run::STATUS_COMPLETED)
            ->groupBy('r.player, u.userNickname')
            ->orderBy('score', 'DESC')
            ->addOrderBy('u.userNickname', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return $result;
    }

    /**
     * @return list<array{id: int, name: string, score: int, players: int}>
     */
    public function findClanRankingByHunt(Hunt $hunt): array
    {
        /** @var list<array{clanId: int|string, name: string, best: int|string}> $rows */
        $rows = $this->createQueryBuilder('r')
            ->select('IDENTITY(r.clan) AS clanId, c.clanName AS name, MAX(r.finalScore) AS best')
            ->join('r.clan', 'c')
            ->where('r.hunt = :hunt')
            ->andWhere('r.runStatus = :status')
            ->andWhere('r.finalScore IS NOT NULL')
            ->setParameter('hunt', $hunt)
            ->setParameter('status', Run::STATUS_COMPLETED)
            ->groupBy('r.clan, c.clanName, r.player')
            ->getQuery()
            ->getArrayResult();

        $clans = [];
        foreach ($rows as $row) {
            $clans[(int) $row['clanId']]['name'] = $row['name'];
            $clans[(int) $row['clanId']]['scores'][] = (int) $row['best'];
        }

        $ranking = [];
        foreach ($clans as $id => $clan) {
            $score = ClanScore::forHunt($clan['scores']);
            if (null !== $score) {
                $ranking[] = ['id' => $id, 'name' => $clan['name'], 'score' => $score, 'players' => \count($clan['scores'])];
            }
        }

        usort($ranking, static fn (array $first, array $second): int => [$second['score'], $first['name']] <=> [$first['score'], $second['name']]);

        return $ranking;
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
     * @return list<array{id: int|string, name: string, score: int|string|null}>
     */
    public function findBestClanScores(?Hunt $hunt = null): array
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->select('IDENTITY(r.clan) AS id', 'c.clanName AS name', 'MAX(r.finalScore) AS score')
            ->join('r.clan', 'c')
            ->where('r.runStatus = :status')
            ->setParameter('status', Run::STATUS_COMPLETED)
            ->groupBy('r.clan', 'c.clanName', 'r.player', 'r.hunt');

        /** @var list<array{id: int|string, name: string, score: int|string|null}> $rows */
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
