<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Factory\RiddleFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class RiddleFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        RiddleFactory::createMany(100);
    }

    public function getDependencies(): array
    {
        return [HuntFixtures::class, LocationFixtures::class];
    }
}
