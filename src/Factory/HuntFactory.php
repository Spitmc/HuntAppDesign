<?php

namespace App\Factory;

use App\Entity\Hunt;
use App\Enum\difficultyEnum;
use App\Enum\huntStatusEnum;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Hunt>
 */
final class HuntFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return Hunt::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'huntTitle' => substr(self::faker()->sentence(4), 0, 120),
            'huntDescription' => self::faker()->text(255),
            'huntStatus' => self::faker()->randomElement(huntStatusEnum::cases()),
            'huntCreatedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeThisYear()),
            'huntPublishedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween('-1 month', '+1 month')),
            'huntEstimatedMinutes' => self::faker()->numberBetween(30, 180),
            'difficultyLevel' => self::faker()->randomElement(difficultyEnum::cases()),
            'team' => TeamFactory::random(),
            'participant' => UserFactory::random(),
            'location' => LocationFactory::random(),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
