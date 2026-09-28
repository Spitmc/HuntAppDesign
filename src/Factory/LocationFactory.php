<?php

namespace App\Factory;

use App\Entity\Location;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Location>
 */
final class LocationFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return Location::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'locationLabel' => substr(self::faker()->streetName(), 0, 120),
            'latitude' => self::faker()->numberBetween(-9000000, 9000000),
            'longitude' => self::faker()->numberBetween(-18000000, 18000000),
            'locationImage' => self::faker()->text(50),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
