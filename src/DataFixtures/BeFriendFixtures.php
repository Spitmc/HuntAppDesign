<?php

namespace App\DataFixtures;

use App\Factory\BeFriendFactory;
use App\Factory\UserFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class BeFriendFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $users = UserFactory::all();
        $userCount = count($users);
        for ($i = 0; $i < $userCount; ++$i) {
            for ($j = $i + 1; $j <= $i + 2; ++$j) {
                if (isset($users[$j])) {
                    BeFriendFactory::createOne([
                        'requester' => $users[$i],
                        'addressee' => $users[$j],
                    ]);
                }
            }
        }
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class];
    }
}
