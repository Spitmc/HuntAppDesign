<?php

namespace App\Factory;

use App\Entity\IncludeTo;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<IncludeTo>
 */
final class IncludeToFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return IncludeTo::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'riddlePosition' => self::faker()->numberBetween(1, 10),
            'hunt' => HuntFactory::random(),
            'riddle' => RiddleFactory::random(),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
