<?php

namespace App\Repository;

use App\Entity\Hunt;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Hunt>
 */
class HuntRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Hunt::class);
    }

    /**
     * @return Hunt[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('h')
            ->distinct()
            ->leftJoin('h.team', 't')
            ->leftJoin('t.belongTos', 'b')
            ->where('(h.participant = :user OR b.userRelation = :user) AND h.huntStatus != :status')
            ->orWhere()
            ->setParameter('user', $user)
            ->setParameter('status', huntStatusEnum::HUNT_ARCHIVED)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Hunt[]
     */
    public function findByUserArchived(User $user): array
    {
        return $this->createQueryBuilder('h')
            ->distinct()
            ->leftJoin('h.team', 't')
            ->leftJoin('t.belongTos', 'b')
            ->where('(h.participant = :user OR b.userRelation = :user) AND h.huntStatus = :status')
            ->setParameter('user', $user)
            ->setParameter('status', huntStatusEnum::HUNT_ARCHIVED)
            ->getQuery()
            ->getResult();
    }

    public function findByUserAndId(User $user, int $huntId): ?Hunt
    {
        return $this->createQueryBuilder('h')
            ->distinct()
            ->leftJoin('h.team', 't')
            ->leftJoin('t.belongTos', 'b')
            ->where('h.id = :huntId')
            ->andWhere('h.participant = :user OR b.userRelation = :user')
            ->setParameter('user', $user)
            ->setParameter('huntId', $huntId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    //    /**
    //     * @return Hunt[] Returns an array of Hunt objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('h')
    //            ->andWhere('h.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('h.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Hunt
    //    {
    //        return $this->createQueryBuilder('h')
    //            ->andWhere('h.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
