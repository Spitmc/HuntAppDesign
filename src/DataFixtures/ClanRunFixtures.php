<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\JoinClan;
use App\Entity\Run;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Links each run to the clan of its player, as when the run is played.
 */
class ClanRunFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $joinClanRepository = $manager->getRepository(JoinClan::class);

        foreach ($manager->getRepository(Run::class)->findAll() as $index => $run) {
            if (0 === $index % 3) {
                continue;
            }
            $joinClan = $joinClanRepository->findOneBy(['userRelation' => $run->getPlayer()]);
            if (null !== $joinClan) {
                $run->setClan($joinClan->getClan());
            }
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [RunFixtures::class, ClanFixtures::class];
    }
}
