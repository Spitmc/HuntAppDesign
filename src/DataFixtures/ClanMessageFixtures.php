<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Clan;
use App\Entity\JoinClan;
use App\Factory\MessageFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Creates a few messages in each clan, written by its members.
 */
class ClanMessageFixtures extends Fixture implements DependentFixtureInterface
{
    private const int MESSAGES_PER_CLAN = 5;

    public function load(ObjectManager $manager): void
    {
        $joinClanRepository = $manager->getRepository(JoinClan::class);

        foreach ($manager->getRepository(Clan::class)->findAll() as $clan) {
            $members = $joinClanRepository->findBy(['clan' => $clan]);

            for ($i = 0; $i < self::MESSAGES_PER_CLAN; ++$i) {
                MessageFactory::createOne([
                    'team' => null,
                    'clan' => $clan,
                    'sender' => $members[array_rand($members)]->getUserRelation(),
                ]);
            }
        }
    }

    public function getDependencies(): array
    {
        return [ClanFixtures::class, MessageFixtures::class];
    }
}
