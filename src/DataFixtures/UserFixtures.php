<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Enum\rolesEnum;
use App\Factory\UserFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class UserFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        UserFactory::createOne([
            'userEmail' => 'admin@example.com',
            'roles' => [rolesEnum::ROLE_ADMIN->value],
        ]);
        UserFactory::createOne([
            'userEmail' => 'designer@example.com',
            'roles' => [rolesEnum::ROLE_DESIGNER->value],
        ]);
        UserFactory::createOne([
            'userEmail' => 'player@example.com',
            'roles' => [rolesEnum::ROLE_PLAYER->value],
        ]);
        UserFactory::createMany(50);
    }
}
