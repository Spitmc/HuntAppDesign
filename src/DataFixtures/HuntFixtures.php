<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Factory\HuntFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class HuntFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        HuntFactory::createMany(30);
    }

    public function getDependencies(): array
    {
        return [TeamFixtures::class, UserFixtures::class, LocationFixtures::class];
    }
}
