<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Entity\BeFriend;
use App\Entity\User;
use App\Enum\friendshipStatusEnum;
use App\Enum\rolesEnum;
use App\Factory\BeFriendFactory;
use App\Factory\UserFactory;
use App\Tests\Support\ApplicationTester;
use Codeception\Attribute\Examples;
use Codeception\Example;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

final class FriendApiCest
{
    /**
     * @param Example<int, string> $example
     */
    #[Examples('/api/me/friends')]
    #[Examples('/api/me/friend_requests')]
    #[Examples('/api/me/conversations')]
    public function testFriendRoutesRequireAuthentication(ApplicationTester $I, Example $example): void
    {
        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendGet($example[0]);

        $I->seeResponseCodeIs(401);
    }

    /**
     * @throws \Throwable
     */
    public function testPlayerSendsFriendRequestAsHimself(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me_player');
        $other = $this->createPlayer('other_player');
        $third = $this->createPlayer('third_player');

        $this->actAs($I, $me);
        $I->sendPost('/api/be_friends', [
            'userId' => $other->getId(),
            'requester' => '/api/users/'.$third->getId(),
            'friendshipStatus' => friendshipStatusEnum::ACCEPTED->value,
        ]);

        $I->seeResponseCodeIs(201);
        $data = $this->grabJson($I);
        $I->assertSame('/api/users/'.$me->getId(), $data['requester']);
        $I->assertSame('/api/users/'.$other->getId(), $data['addressee']);
        $I->assertSame(friendshipStatusEnum::PENDING->value, $data['friendshipStatus']);
    }

    /**
     * @throws \Throwable
     */
    public function testInvalidFriendRequestsAreRejected(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me_player');
        $sent = $this->createPlayer('sent_player');
        $received = $this->createPlayer('received_player');
        $friend = $this->createPlayer('friend_player');
        $this->createFriendship($me, $sent, friendshipStatusEnum::PENDING);
        $this->createFriendship($received, $me, friendshipStatusEnum::PENDING);
        $this->createFriendship($friend, $me, friendshipStatusEnum::ACCEPTED);

        $this->actAs($I, $me);
        foreach ([$me, $sent, $received, $friend] as $user) {
            $I->sendPost('/api/be_friends', ['userId' => $user->getId()]);
            $I->seeResponseCodeIs(422);
        }

        $I->sendPost('/api/be_friends', ['userId' => 999999]);
        $I->seeResponseCodeIs(404);
    }

    /**
     * @throws \Throwable
     */
    public function testOnlyAddresseeCanAcceptRequest(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me_player');
        $other = $this->createPlayer('other_player');
        $request = $this->createFriendship($other, $me, friendshipStatusEnum::PENDING);
        $url = '/api/be_friends/'.$request->getId().'/accept';

        $this->actAs($I, $other);
        $I->sendPatch($url);
        $I->seeResponseCodeIs(403);

        $this->actAs($I, $me);
        $I->sendPatch($url);
        $I->seeResponseCodeIs(200);
        $I->assertSame(friendshipStatusEnum::ACCEPTED->value, $this->grabJson($I)['friendshipStatus']);

        $I->sendPatch($url);
        $I->seeResponseCodeIs(422);
    }

    /**
     * @throws \Throwable
     */
    public function testDeclinedRequestCanBeSentAgain(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me_player');
        $other = $this->createPlayer('other_player');
        $request = $this->createFriendship($me, $other, friendshipStatusEnum::PENDING);

        $this->actAs($I, $other);
        $I->sendPatch('/api/be_friends/'.$request->getId().'/decline');
        $I->seeResponseCodeIs(200);
        $I->assertSame(friendshipStatusEnum::REFUSED->value, $this->grabJson($I)['friendshipStatus']);

        $this->actAs($I, $me);
        $I->sendPost('/api/be_friends', ['userId' => $other->getId()]);
        $I->seeResponseCodeIs(201);
        $I->assertSame($request->getId(), $this->grabJson($I)['id']);
        $I->assertSame(friendshipStatusEnum::PENDING->value, $this->grabJson($I)['friendshipStatus']);
    }

    /**
     * @throws \Throwable
     */
    public function testStrangerCannotReadOrDeleteFriendship(ApplicationTester $I): void
    {
        $friendship = $this->createFriendship($this->createPlayer('first_player'), $this->createPlayer('second_player'), friendshipStatusEnum::ACCEPTED);

        $this->actAs($I, $this->createPlayer('stranger_player'));
        $I->sendGet('/api/be_friends/'.$friendship->getId());
        $I->seeResponseCodeIs(403);
        $I->sendDelete('/api/be_friends/'.$friendship->getId());
        $I->seeResponseCodeIs(403);
        $I->sendGet('/api/be_friends');
        $I->seeResponseCodeIs(403);
    }

    /**
     * @throws \Throwable
     */
    public function testFriendCanRemoveFriendship(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me_player');
        $friendship = $this->createFriendship($this->createPlayer('other_player'), $me, friendshipStatusEnum::ACCEPTED);

        $this->actAs($I, $me);
        $I->sendDelete('/api/be_friends/'.$friendship->getId());
        $I->seeResponseCodeIs(204);

        $I->sendGet('/api/me/friends');
        $I->assertSame([], $this->grabJson($I));
    }

    /**
     * @throws \Throwable
     */
    public function testMyFriendsAndRequestsAreSorted(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me_player');
        $this->createFriendship($me, $this->createPlayer('zoe'), friendshipStatusEnum::ACCEPTED);
        $this->createFriendship($this->createPlayer('alice'), $me, friendshipStatusEnum::ACCEPTED);
        $this->createFriendship($this->createPlayer('received_player'), $me, friendshipStatusEnum::PENDING);
        $this->createFriendship($me, $this->createPlayer('sent_player'), friendshipStatusEnum::PENDING);
        $this->createFriendship($me, $this->createPlayer('refused_player'), friendshipStatusEnum::REFUSED);
        $this->createFriendship($this->createPlayer('x_player'), $this->createPlayer('y_player'), friendshipStatusEnum::ACCEPTED);

        $this->actAs($I, $me);
        $I->sendGet('/api/me/friends');
        $I->seeResponseCodeIs(200);
        $I->assertSame(['alice', 'zoe'], array_column(array_column($this->grabJson($I), 'friend'), 'nickname'));

        $I->sendGet('/api/me/friend_requests');
        $I->seeResponseCodeIs(200);
        $data = $this->grabJson($I);
        $I->assertSame(['received_player'], array_column(array_column($data['received'], 'user'), 'nickname'));
        $I->assertSame(['sent_player'], array_column(array_column($data['sent'], 'user'), 'nickname'));
    }

    /**
     * @throws \Throwable
     */
    public function testPlayersCanBeSearchedByNickname(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me_player');
        $this->createPlayer('Zetta_Barton');
        $this->createPlayer('other_player');

        $this->actAs($I, $me);
        $I->sendGet('/api/users', ['userNickname' => 'zetta']);

        $I->seeResponseCodeIs(200);
        $I->assertSame(['Zetta_Barton'], array_column($this->grabJson($I)['member'], 'userNickname'));
    }

    private function createPlayer(string $nickname): User
    {
        /** @var User $user */
        $user = UserFactory::createOne([
            'userEmail' => $nickname.'@example.com',
            'userNickname' => $nickname,
            'roles' => [rolesEnum::ROLE_PLAYER->value],
        ]);

        return $user;
    }

    private function createFriendship(User $requester, User $addressee, friendshipStatusEnum $status): BeFriend
    {
        /** @var BeFriend $friendship */
        $friendship = BeFriendFactory::createOne([
            'requester' => $requester,
            'addressee' => $addressee,
            'friendshipStatus' => $status,
            'requestedAt' => new \DateTimeImmutable(),
            'respondedAt' => friendshipStatusEnum::PENDING === $status ? null : new \DateTimeImmutable(),
        ]);

        return $friendship;
    }

    /**
     * @throws \Throwable
     */
    private function actAs(ApplicationTester $I, User $user): void
    {
        $token = $I->grabService(JWTTokenManagerInterface::class)->create($user);

        $I->haveHttpHeader('Authorization', 'Bearer '.$token);
        $I->haveHttpHeader('Accept', 'application/ld+json');
        $I->haveHttpHeader('Content-Type', 'application/ld+json');
    }

    /**
     * @return array<mixed>
     */
    private function grabJson(ApplicationTester $I): array
    {
        return json_decode($I->grabResponse(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
