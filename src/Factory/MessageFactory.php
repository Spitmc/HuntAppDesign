<?php

namespace App\Factory;

use App\Entity\Message;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Message>
 */
final class MessageFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return Message::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'messageContent' => self::faker()->realText(200),
            'sendAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeThisMonth()),
            'sender' => UserFactory::random(),
            'team' => TeamFactory::random(),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
