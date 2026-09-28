<?php

namespace App\DataFixtures;

use App\Enum\rolesEnum;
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
        UserFactory::createOne([
            'userEmail' => 'designer@iut-reims.fr',
            'roles' => [rolesEnum::ROLE_DESIGNER->value],
        ]);
        UserFactory::createOne([
            'userEmail' => 'player@iut-reims.fr',
            'roles' => [rolesEnum::ROLE_PLAYER->value],
        ]);
        UserFactory::createMany(50);
        TeamFactory::createMany(10);

        $manager->flush();
    }
}
