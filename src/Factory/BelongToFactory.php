<?php

namespace App\Factory;

use App\Entity\BelongTo;
use App\Enum\teamRolesEnum;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<BelongTo>
 */
final class BelongToFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return BelongTo::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'userRelation' => UserFactory::random(),
            'team' => TeamFactory::random(),
            'teamRole' => self::faker()->randomElement(teamRolesEnum::cases()),
            'joinedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeThisYear()),
            'lastReadAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
