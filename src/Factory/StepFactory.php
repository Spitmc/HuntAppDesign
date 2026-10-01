<?php

namespace App\Factory;

use App\Entity\Step;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Step>
 */
final class StepFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return Step::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        $arrivedAt = self::faker()->dateTimeThisMonth();
        $isSolved = self::faker()->boolean(80);

        return [
            'arrivedAt' => \DateTimeImmutable::createFromMutable($arrivedAt),
            'solvedAt' => $isSolved ? \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween($arrivedAt, 'now')) : null,
            'attemptCount' => self::faker()->numberBetween(1, 5),
            'riddle' => RiddleFactory::random(),
            'run' => RunFactory::random(),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
