<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Enum\teamRolesEnum;
use App\Factory\BelongToFactory;
use App\Factory\TeamFactory;
use App\Factory\UserFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class BelongToFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $designer = UserFactory::findOrCreate(['userEmail' => 'designer@example.com']);
        $teams = TeamFactory::all();

        if (!empty($teams)) {
            BelongToFactory::createOne([
                'userRelation' => $designer,
                'team' => $teams[0],
                'teamRole' => teamRolesEnum::cases()[0],
            ]);
        }

        foreach (UserFactory::all() as $user) {
            if ($user->getId() !== $designer->getId()) {
                BelongToFactory::createOne(['userRelation' => $user]);
            }
        }
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class, TeamFixtures::class];
    }
}
