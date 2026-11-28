<?php

namespace App\DataFixtures;

use App\Factory\PrivateMessageFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class PrivateMessageFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        PrivateMessageFactory::createMany(100);
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class];
    }
}
