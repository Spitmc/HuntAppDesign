<?php

namespace App\Repository;

use App\Entity\BelongTo;
use App\Entity\Team;
use App\Entity\User;
use App\Enum\teamRolesEnum;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BelongTo>
 */
class BelongToRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BelongTo::class);
    }

    public function findMembership(User $user, Team $team): ?BelongTo
    {
        return $this->findOneBy(['userRelation' => $user, 'team' => $team]);
    }

    /**
     * @return BelongTo[]
     */
    public function findByUserWithTeam(User $user): array
    {
        return $this->createQueryBuilder('b')
            ->addSelect('t')
            ->join('b.team', 't')
            ->where('b.userRelation = :user')
            ->setParameter('user', $user)
            ->orderBy('t.teamName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countOwners(Team $team): int
    {
        return $this->count(['team' => $team, 'teamRole' => teamRolesEnum::ROLE_OWNER]);
    }
}
