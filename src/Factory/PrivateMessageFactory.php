<?php

namespace App\Factory;

use App\Entity\PrivateMessage;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<PrivateMessage>
 */
final class PrivateMessageFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return PrivateMessage::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        $sentAt = self::faker()->dateTimeThisMonth();

        return [
            'privateMessageContent' => self::faker()->realText(200),
            'privateMessageSentAt' => \DateTimeImmutable::createFromMutable($sentAt),
            'privateMessageReadAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween($sentAt, 'now')),
            'sender' => UserFactory::random(),
            'receiver' => UserFactory::random(),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
