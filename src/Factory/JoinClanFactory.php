<?php

namespace App\Factory;

use App\Entity\JoinClan;
use App\Enum\clanRoleEnum;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<JoinClan>
 */
final class JoinClanFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return JoinClan::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'userRelation' => UserFactory::random(),
            'clan' => ClanFactory::random(),
            'clanRole' => clanRoleEnum::CLAN_MEMBER,
            'clanJoinedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeThisYear()),
            'clanLastReadAt' => self::faker()->boolean()
                ? \DateTimeImmutable::createFromMutable(self::faker()->dateTimeThisMonth())
                : null,
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
