<?php

namespace App\DataFixtures;

use App\Enum\rolesEnum;
use App\Enum\teamRolesEnum;
use App\Factory\BelongToFactory;
use App\Factory\HuntFactory;
use App\Factory\LocationFactory;
use App\Factory\RiddleFactory;
use App\Factory\TeamFactory;
use App\Factory\UserFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        UserFactory::createOne([
            'userEmail' => 'admin@iut-reims.fr',
            'roles' => [rolesEnum::ROLE_ADMIN->value],
        ]);
        $designer = UserFactory::createOne([
            'userEmail' => 'designer@iut-reims.fr',
            'roles' => [rolesEnum::ROLE_DESIGNER->value],
        ]);
        UserFactory::createOne([
            'userEmail' => 'player@iut-reims.fr',
            'roles' => [rolesEnum::ROLE_PLAYER->value],
        ]);
        $randomUsers = UserFactory::createMany(50);
        $teams = TeamFactory::createMany(10);
        BelongToFactory::createOne([
            'userRelation' => $designer,
            'team' => $teams[0],
            'teamRole' => teamRolesEnum::cases()[0],
        ]);

        foreach ($randomUsers as $user) {
            BelongToFactory::createOne([
                'userRelation' => $user,
            ]);
        }
        LocationFactory::createMany(15);
        HuntFactory::createMany(30);
        RiddleFactory::createMany(100);
        $manager->flush();
    }
}
