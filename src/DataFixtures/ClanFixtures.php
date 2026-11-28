<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\User;
use App\Enum\clanRoleEnum;
use App\Enum\rolesEnum;
use App\Factory\ClanFactory;
use App\Factory\JoinClanFactory;
use App\Factory\UserFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class ClanFixtures extends Fixture implements DependentFixtureInterface
{
    private const array CLAN_SIZES = [6, 4, 3, 2, 1];

    public function load(ObjectManager $manager): void
    {
        $players = array_values(array_filter(
            UserFactory::all(),
            static fn (User $user): bool => in_array(rolesEnum::ROLE_PLAYER->value, $user->getRoles(), true),
        ));

        usort(
            $players,
            static fn (User $first, User $second): int => (int) !str_starts_with((string) $first->getUserEmail(), 'player@')
                <=> (int) !str_starts_with((string) $second->getUserEmail(), 'player@'),
        );

        $offset = 0;
        foreach (self::CLAN_SIZES as $size) {
            $members = array_slice($players, $offset, $size);
            if ([] === $members) {
                break;
            }
            $offset += $size;

            $clan = ClanFactory::createOne();
            foreach ($members as $index => $member) {
                JoinClanFactory::createOne([
                    'userRelation' => $member,
                    'clan' => $clan,
                    'clanRole' => 0 === $index ? clanRoleEnum::CLAN_CHIEF : clanRoleEnum::CLAN_MEMBER,
                ]);
            }
        }
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class, AppFixtures::class];
    }
}
