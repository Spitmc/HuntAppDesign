<?php

namespace App\Repository;

use App\Entity\BeFriend;
use App\Entity\User;
use App\Enum\friendshipStatusEnum;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BeFriend>
 */
class BeFriendRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BeFriend::class);
    }

    /**
     * @return list<BeFriend>
     */
    public function findByUserAndStatus(User $user, friendshipStatusEnum $status): array
    {
        return $this->createQueryBuilder('f')
            ->addSelect('requester', 'addressee')
            ->join('f.requester', 'requester')
            ->join('f.addressee', 'addressee')
            ->where('f.friendshipStatus = :status')
            ->andWhere('f.requester = :user OR f.addressee = :user')
            ->setParameter('status', $status)
            ->setParameter('user', $user)
            ->orderBy('f.requestedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function areFriends(User $user, User $other): bool
    {
        return 0 < (int) $this->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->where('f.friendshipStatus = :accepted')
            ->andWhere('(f.requester = :user AND f.addressee = :other) OR (f.requester = :other AND f.addressee = :user)')
            ->setParameter('accepted', friendshipStatusEnum::ACCEPTED)
            ->setParameter('user', $user)
            ->setParameter('other', $other)
            ->getQuery()
            ->getSingleScalarResult();
    }

    //    /**
    //     * @return BeFriend[] Returns an array of BeFriend objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('b')
    //            ->andWhere('b.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('b.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?BeFriend
    //    {
    //        return $this->createQueryBuilder('b')
    //            ->andWhere('b.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
