<?php

namespace App\Factory;

use App\Entity\Choice;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Choice>
 */
final class ChoiceFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return Choice::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'choiceLabel' => self::faker()->text(100),
            'choicePosition' => self::faker()->numberBetween(1, 4),
            'isCorrect' => self::faker()->boolean(25),
            'riddle' => RiddleFactory::random(),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
