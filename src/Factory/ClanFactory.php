<?php

namespace App\Factory;

use App\Entity\Clan;
use App\Enum\clanJoinModeEnum;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Clan>
 */
final class ClanFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return Clan::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        $joinMode = self::faker()->randomElement(clanJoinModeEnum::cases());

        return [
            'clanName' => ucfirst(self::faker()->unique()->words(2, true)),
            'clanDescription' => self::faker()->text(255),
            'clanCreatedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeThisYear()),
            'clanJoinMode' => $joinMode,
            'clanInviteCode' => clanJoinModeEnum::CLAN_INVITE === $joinMode
                ? strtoupper(self::faker()->unique()->bothify('????-####'))
                : null,
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
