<?php

namespace App\Factory;

use App\Entity\Riddle;
use App\Enum\riddleTypeEnum;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Riddle>
 */
final class RiddleFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return Riddle::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'riddleTitle' => self::faker()->text(120),
            'riddleStatement' => self::faker()->text(255),
            'riddleHint' => self::faker()->boolean() ? self::faker()->text(255) : null,
            'riddlePoints' => self::faker()->numberBetween(0, 100),
            'riddleImage' => null,
            'expectedAnswer' => self::faker()->word(),
            'toleranceRadiusMeters' => self::faker()->numberBetween(5, 500),
            'riddleEstimatedMinutes' => self::faker()->numberBetween(1, 30),
            'riddleType' => self::faker()->randomElement(riddleTypeEnum::cases()),
            'location' => LocationFactory::random(),
            'hunt' => HuntFactory::random(),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
