<?php

namespace App\Repository;

use App\Entity\Message;
use App\Entity\Team;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Message>
 */
class MessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    /**
     * Latest messages of a team, oldest first so they can be displayed as a chat thread.
     *
     * @return Message[]
     */
    public function findLatestByTeam(Team $team, int $limit = 50): array
    {
        /** @var Message[] $messages */
        $messages = $this->createQueryBuilder('m')
            ->addSelect('s')
            ->leftJoin('m.sender', 's')
            ->andWhere('m.team = :team')
            ->setParameter('team', $team)
            ->orderBy('m.sendAt', 'DESC')
            ->addOrderBy('m.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return array_reverse($messages);
    }
}
