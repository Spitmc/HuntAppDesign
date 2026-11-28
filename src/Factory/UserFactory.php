<?php

namespace App\Factory;

use App\Entity\User;
use App\Enum\rolesEnum;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<User>
 */
final class UserFactory extends PersistentObjectFactory
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return User::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'userEmail' => self::faker()->unique()->safeEmail(),
            'userNickname' => self::faker()->unique()->userName(),
            'roles' => [self::faker()->randomElement(rolesEnum::cases())->value],
            'password' => 'password',
            'registeredAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeThisYear()),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this
            ->afterInstantiate(function (User $user): void {
                if ($user->getPassword()) {
                    $user->setPassword(
                        $this->passwordHasher->hashPassword($user, $user->getPassword())
                    );
                }
            });
    }
}
