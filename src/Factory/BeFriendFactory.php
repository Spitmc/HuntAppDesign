<?php

namespace App\Factory;

use App\Entity\BeFriend;
use App\Enum\friendshipStatusEnum;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<BeFriend>
 */
final class BeFriendFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return BeFriend::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        $requestedAt = self::faker()->dateTimeThisYear();
        $isResponded = self::faker()->boolean(60);
        $status = $isResponded
            ? self::faker()->randomElement([friendshipStatusEnum::ACCEPTED, friendshipStatusEnum::REFUSED])
            : friendshipStatusEnum::PENDING;
        $defaults = [
            'requestedAt' => \DateTimeImmutable::createFromMutable($requestedAt),
            'friendshipStatus' => $status,
            'requester' => UserFactory::random(),
            'addressee' => UserFactory::random(),
        ];
        if ($isResponded) {
            $defaults['respondedAt'] = \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween($requestedAt, 'now'));
        }

        return $defaults;
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
