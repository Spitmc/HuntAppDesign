<?php

namespace App\Factory;

use App\Entity\Run;
use App\Enum\huntStatusEnum;
use App\Enum\rolesEnum;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

use function Zenstruck\Foundry\lazy;

/**
 * @extends PersistentObjectFactory<Run>
 */
final class RunFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return Run::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        $startedAt = self::faker()->dateTimeThisYear();
        $isFinished = self::faker()->boolean(70);

        return [
            'runStartedAt' => \DateTimeImmutable::createFromMutable($startedAt),
            'runEndedAt' => $isFinished ? \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween($startedAt, 'now')) : null,
            'runStatus' => $isFinished ? self::faker()->randomElement([Run::STATUS_COMPLETED, Run::STATUS_ABANDONED]) : Run::STATUS_ONGOING,
            'finalScore' => $isFinished ? self::faker()->numberBetween(0, 1000) : null,
            'hunt' => lazy(static fn () => HuntFactory::random(['huntStatus' => huntStatusEnum::HUNT_PUBLISHED])),
            'player' => lazy(static fn () => UserFactory::random(['roles' => rolesEnum::ROLE_PLAYER])),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
