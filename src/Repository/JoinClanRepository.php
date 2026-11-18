<?php

namespace App\Repository;

use App\Entity\JoinClan;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<JoinClan>
 */
class JoinClanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, JoinClan::class);
    }

    public function findClanIdByUser(User $user): ?int
    {
        return $this->findOneBy(['userRelation' => $user])
            ?->getClan()
            ?->getId();
    }
}
