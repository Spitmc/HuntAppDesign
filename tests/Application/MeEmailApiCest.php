<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Entity\User;
use App\Enum\rolesEnum;
use App\Factory\UserFactory;
use App\Tests\Support\ApplicationTester;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

final class MeEmailApiCest
{
    public function testChangingEmailRequiresAuthentication(ApplicationTester $I): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendPost('/api/me/email', ['email' => 'new@example.com', 'password' => 'password']);

        $I->seeResponseCodeIs(401);
    }

    /**
     * @throws \Throwable
     */
    public function testWrongPasswordKeepsEmail(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');

        $this->actAs($I, $me);
        $I->sendPost('/api/me/email', ['email' => 'new@example.com', 'password' => 'wrong']);

        $I->seeResponseCodeIs(422);
        $I->seeResponseContainsJson(['detail' => 'Le mot de passe est incorrect.']);
        $I->seeInRepository(User::class, ['id' => $me->getId(), 'userEmail' => 'me@example.com']);
    }

    /**
     * @throws \Throwable
     */
    public function testEmailIsChangedWithPasswordAndNewTokenWorks(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');

        $this->actAs($I, $me);
        $I->sendPost('/api/me/email', ['email' => 'new@example.com', 'password' => 'password']);

        $I->seeResponseCodeIs(200);
        $I->seeInRepository(User::class, ['id' => $me->getId(), 'userEmail' => 'new@example.com']);

        $token = json_decode($I->grabResponse(), true, flags: \JSON_THROW_ON_ERROR)['token'];
        $I->haveHttpHeader('Authorization', 'Bearer '.$token);
        $I->sendGet('/api/me');
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['email' => 'new@example.com']);
    }

    /**
     * @throws \Throwable
     */
    public function testEmailOfAnotherUserIsRejected(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $this->createPlayer('other@example.com', 'other_player');

        $this->actAs($I, $me);
        $I->sendPost('/api/me/email', ['email' => 'other@example.com', 'password' => 'password']);

        $I->seeResponseCodeIs(422);
        $I->seeResponseContainsJson(['detail' => 'Cette adresse email est déjà utilisée.']);
        $I->seeInRepository(User::class, ['id' => $me->getId(), 'userEmail' => 'me@example.com']);
    }

    /**
     * @throws \Throwable
     */
    public function testInvalidEmailIsRejected(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');

        $this->actAs($I, $me);
        $I->sendPost('/api/me/email', ['email' => 'not-an-email', 'password' => 'password']);

        $I->seeResponseCodeIs(422);
        $I->seeResponseContainsJson(['detail' => 'Cette adresse email n\'est pas valide.']);
        $I->seeInRepository(User::class, ['id' => $me->getId(), 'userEmail' => 'me@example.com']);
    }

    /**
     * @throws \Throwable
     */
    public function testPatchCannotChangeEmail(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');

        $this->actAs($I, $me);
        $I->haveHttpHeader('Accept', 'application/ld+json');
        $I->haveHttpHeader('Content-Type', 'application/merge-patch+json');
        $I->sendPatch('/api/users/'.$me->getId(), ['userEmail' => 'new@example.com', 'userNickname' => 'renamed']);

        $I->seeResponseCodeIs(200);
        $I->seeInRepository(User::class, [
            'id' => $me->getId(),
            'userEmail' => 'me@example.com',
            'userNickname' => 'renamed',
        ]);
    }

    private function createPlayer(string $email, string $nickname): User
    {
        return UserFactory::createOne([
            'userEmail' => $email,
            'userNickname' => $nickname,
            'userFirstName' => 'Prénom',
            'userLastName' => 'Nom',
            'roles' => [rolesEnum::ROLE_PLAYER->value],
        ]);
    }

    /**
     * @throws \Throwable
     */
    private function actAs(ApplicationTester $I, User $user): void
    {
        $token = $I->grabService(JWTTokenManagerInterface::class)->create($user);

        $I->haveHttpHeader('Authorization', 'Bearer '.$token);
        $I->haveHttpHeader('Accept', 'application/json');
        $I->haveHttpHeader('Content-Type', 'application/json');
    }
}
