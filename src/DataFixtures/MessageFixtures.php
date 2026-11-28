<?php

namespace App\DataFixtures;

use App\Factory\MessageFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class MessageFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        MessageFactory::createMany(150);
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class, TeamFixtures::class];
    }
}
