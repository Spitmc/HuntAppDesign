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
            'locationLabel' => self::faker()->streetName(),
            'latitude' => self::faker()->numberBetween(-90.00, 90.00),
            'longitude' => self::faker()->numberBetween(-180.00, 180.00),
            'locationImage' => self::faker()->text(50),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
