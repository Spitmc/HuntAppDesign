<?php

namespace App\Repository;

use App\Entity\PrivateMessage;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PrivateMessage>
 */
class PrivateMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PrivateMessage::class);
    }

    /**
     * @return list<PrivateMessage>
     */
    public function findLastMessages(User $user): array
    {
        $newer = $this->createQueryBuilder('newer')
            ->select('1')
            ->where('(newer.sender = m.sender AND newer.receiver = m.receiver) OR (newer.sender = m.receiver AND newer.receiver = m.sender)')
            ->andWhere('newer.privateMessageSentAt > m.privateMessageSentAt OR (newer.privateMessageSentAt = m.privateMessageSentAt AND newer.id > m.id)');

        return $this->createQueryBuilder('m')
            ->addSelect('sender', 'receiver')
            ->join('m.sender', 'sender')
            ->join('m.receiver', 'receiver')
            ->where('m.sender = :user OR m.receiver = :user')
            ->andWhere('m.sender <> m.receiver')
            ->andWhere('NOT EXISTS ('.$newer->getDQL().')')
            ->setParameter('user', $user)
            ->orderBy('m.privateMessageSentAt', 'DESC')
            ->addOrderBy('m.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Paginator<PrivateMessage>
     */
    public function paginateConversation(User $user, User $other, int $offset, int $limit): Paginator
    {
        $query = $this->createQueryBuilder('m')
            ->where('(m.sender = :user AND m.receiver = :other) OR (m.sender = :other AND m.receiver = :user)')
            ->setParameter('user', $user)
            ->setParameter('other', $other)
            ->orderBy('m.privateMessageSentAt', 'DESC')
            ->addOrderBy('m.id', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery();

        return new Paginator($query, false);
    }

    //    /**
    //     * @return PrivateMessage[] Returns an array of PrivateMessage objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?PrivateMessage
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
