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
        $ids = $this->getEntityManager()->getConnection()->fetchFirstColumn(
            'SELECT DISTINCT ON (LEAST(sender_id, receiver_id), GREATEST(sender_id, receiver_id)) id
            FROM private_message
            WHERE (sender_id = :user OR receiver_id = :user) AND sender_id IS NOT NULL AND sender_id <> receiver_id
            ORDER BY LEAST(sender_id, receiver_id), GREATEST(sender_id, receiver_id), private_message_sent_at DESC, id DESC',
            ['user' => $user->getId()],
        );
        if ([] === $ids) {
            return [];
        }

        return $this->createQueryBuilder('m')
            ->addSelect('sender', 'receiver')
            ->join('m.sender', 'sender')
            ->join('m.receiver', 'receiver')
            ->where('m.id IN (:ids)')
            ->setParameter('ids', $ids)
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
