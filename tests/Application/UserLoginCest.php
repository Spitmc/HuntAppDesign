<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Entity\User;
use App\Factory\UserFactory;
use App\Tests\Support\ApplicationTester;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class UserLoginCest
{
    public function testUserIsFoundByEmail(ApplicationTester $I): void
    {
        UserFactory::createOne(['userEmail' => 'player@example.com', 'userNickname' => 'player']);

        $user = $this->provider($I)->loadUserByIdentifier('player@example.com');

        $I->assertSame('player@example.com', $user->getUserIdentifier());
    }

    public function testUserIsFoundByNickname(ApplicationTester $I): void
    {
        UserFactory::createOne(['userEmail' => 'player@example.com', 'userNickname' => 'player']);

        $user = $this->provider($I)->loadUserByIdentifier('player');

        $I->assertSame('player@example.com', $user->getUserIdentifier());
    }

    public function testUnknownIdentifierIsRejected(ApplicationTester $I): void
    {
        UserFactory::createOne(['userEmail' => 'player@example.com', 'userNickname' => 'player']);

        $I->expectThrowable(UserNotFoundException::class, function () use ($I): void {
            $this->provider($I)->loadUserByIdentifier('unknown');
        });
    }

    public function testNicknameCannotContainAtSign(ApplicationTester $I): void
    {
        $user = (new User())
            ->setUserEmail('player@example.com')
            ->setUserNickname('other@example.com');

        $messages = [];
        foreach ($I->grabService(ValidatorInterface::class)->validateProperty($user, 'userNickname') as $violation) {
            $messages[] = $violation->getMessage();
        }

        $I->assertSame(['Le pseudonyme ne peut pas contenir le caractère @.'], $messages);
    }

    /**
     * @return UserProviderInterface<User>
     */
    private function provider(ApplicationTester $I): UserProviderInterface
    {
        /** @var UserProviderInterface<User> $provider */
        $provider = $I->grabService('security.user.provider.concrete.app_user_provider');

        return $provider;
    }
}
