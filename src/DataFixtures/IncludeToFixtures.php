<?php

namespace App\DataFixtures;

use App\Factory\HuntFactory;
use App\Factory\IncludeToFactory;
use App\Factory\RiddleFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class IncludeToFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $hunts = HuntFactory::all();
        $riddles = RiddleFactory::all();
        $riddleIndex = 0;

        foreach ($hunts as $hunt) {
            for ($position = 1; $position <= 3; ++$position) {
                if (isset($riddles[$riddleIndex])) {
                    IncludeToFactory::createOne([
                        'hunt' => $hunt,
                        'riddle' => $riddles[$riddleIndex],
                        'riddlePosition' => $position,
                    ]);
                    ++$riddleIndex;
                }
            }
        }
    }

    public function getDependencies(): array
    {
        return [HuntFixtures::class, RiddleFixtures::class];
    }
}
