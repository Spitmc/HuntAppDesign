<?php

namespace App\Factory;

use App\Entity\Hunt;
use App\Enum\difficultyEnum;
use App\Enum\huntStatusEnum;
use App\Enum\rolesEnum;
use Jdenticon\Identicon;
use Zenstruck\Foundry\LazyValue;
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

    /**
     * Generate a png image from string.
     *
     * @return resource
     */
    protected static function createImage(string $value)
    {
        $icon = new Identicon();
        $icon->setValue($value);
        $icon->setSize(300);

        return fopen($icon->getImageDataUri('png'), 'r');
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        $huntName = self::faker()->words(3, true);

        return [
            'huntTitle' => self::faker()->sentence(4),
            'huntDescription' => self::faker()->text(255),
            'huntStatus' => self::faker()->randomElement(huntStatusEnum::cases()),
            'huntCreatedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeThisYear()),
            'huntPublishedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween('-1 month', '+1 month')),
            'huntEstimatedMinutes' => self::faker()->numberBetween(30, 180),
            'coverImage' => self::createImage($huntName),
            'difficultyLevel' => self::faker()->randomElement(difficultyEnum::cases()),
            'team' => LazyValue::new(static fn (): object => TeamFactory::count() > 0 ? TeamFactory::random() : TeamFactory::createOne()),
            'participant' => LazyValue::new(static function () {
                if (UserFactory::count() > 0) {
                    return UserFactory::random();
                }

                return UserFactory::createOne([
                    'userEmail' => self::faker()->unique()->safeEmail(),
                    'userNickname' => self::faker()->userName(),
                    'roles' => [rolesEnum::ROLE_DESIGNER->value],
                    'password' => 'password',
                ]);
            }),
            'location' => LazyValue::new(static fn (): object => LocationFactory::count() > 0 ? LocationFactory::random() : LocationFactory::createOne()),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
