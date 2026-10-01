<?php

namespace App\DataFixtures;

use App\Factory\RunFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class RunFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        RunFactory::createMany(50);
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class, HuntFixtures::class];
    }
}
