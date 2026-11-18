<?php

namespace App\Repository;

use App\Entity\Hunt;
use App\Entity\Run;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
     * @return list<array{id: int|string, name: string, score: int|string}>
     */
    public function findClanRankingByHunt(Hunt $hunt): array
    {
        /** @var list<array{id: int|string, name: string, score: int|string}> $result */
        $result = $this->createQueryBuilder('r')
            ->select('IDENTITY(r.clan) AS id, c.clanName AS name, COALESCE(SUM(r.finalScore), 0) AS score')
            ->join('r.clan', 'c')
            ->where('r.hunt = :hunt')
            ->andWhere('r.runStatus = :status')
            ->setParameter('hunt', $hunt)
            ->setParameter('status', Run::STATUS_COMPLETED)
            ->groupBy('r.clan, c.clanName')
            ->orderBy('score', 'DESC')
            ->addOrderBy('c.clanName', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return $result;
    }
}
