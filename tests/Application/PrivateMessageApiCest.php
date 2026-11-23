<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Entity\PrivateMessage;
use App\Entity\User;
use App\Enum\friendshipStatusEnum;
use App\Enum\rolesEnum;
use App\Factory\BeFriendFactory;
use App\Factory\PrivateMessageFactory;
use App\Factory\UserFactory;
use App\Tests\Support\ApplicationTester;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

final class PrivateMessageApiCest
{
    /**
     * @throws \Throwable
     */
    public function testPlayerCanOnlyWriteToFriends(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me_player');
        $friend = $this->createPlayer('friend_player');
        $stranger = $this->createPlayer('stranger_player');
        $pending = $this->createPlayer('pending_player');
        $this->createFriendship($me, $friend, friendshipStatusEnum::ACCEPTED);
        $this->createFriendship($me, $pending, friendshipStatusEnum::PENDING);

        $this->actAs($I, $me);
        $I->sendPost('/api/users/'.$friend->getId().'/private_messages', [
            'content' => '  Salut !  ',
            'sender' => '/api/users/'.$friend->getId(),
        ]);
        $I->seeResponseCodeIs(201);
        $data = $this->grabJson($I);
        $I->assertSame('Salut !', $data['privateMessageContent']);
        $I->assertSame($me->getId(), $data['senderId']);
        $I->assertSame('/api/users/'.$friend->getId(), $data['receiver']);

        foreach ([$stranger, $pending] as $user) {
            $I->sendPost('/api/users/'.$user->getId().'/private_messages', ['content' => 'Salut !']);
            $I->seeResponseCodeIs(403);
        }

        $I->sendPost('/api/users/'.$friend->getId().'/private_messages', ['content' => '   ']);
        $I->seeResponseCodeIs(422);

        $I->sendPost('/api/users/999999/private_messages', ['content' => 'Salut !']);
        $I->seeResponseCodeIs(404);
    }

    /**
     * @throws \Throwable
     */
    public function testConversationOnlyContainsMessagesBetweenBothPlayers(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me_player');
        $friend = $this->createPlayer('friend_player');
        $other = $this->createPlayer('other_player');
        $first = $this->createMessage($me, $friend, '2026-03-01 10:00');
        $second = $this->createMessage($friend, $me, '2026-03-01 10:05');
        $this->createMessage($me, $other, '2026-03-01 10:10');
        $this->createMessage($other, $friend, '2026-03-01 10:15');

        $this->actAs($I, $me);
        $I->sendGet('/api/users/'.$friend->getId().'/private_messages');

        $I->seeResponseCodeIs(200);
        $I->assertSame([$second->getId(), $first->getId()], array_column($this->grabJson($I)['member'], 'id'));
    }

    /**
     * @throws \Throwable
     */
    public function testConversationIsPaginated(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me_player');
        $friend = $this->createPlayer('friend_player');
        for ($minute = 0; $minute < 55; ++$minute) {
            $this->createMessage($me, $friend, '2026-03-01 10:00 +'.$minute.' minutes');
        }

        $this->actAs($I, $me);
        $I->sendGet('/api/users/'.$friend->getId().'/private_messages');
        $data = $this->grabJson($I);
        $I->assertSame(55, $data['totalItems']);
        $I->assertCount(50, $data['member']);
        $I->assertSame('/api/users/'.$friend->getId().'/private_messages?page=2', $data['view']['next']);

        $I->sendGet('/api/users/'.$friend->getId().'/private_messages', ['page' => 2]);
        $I->assertCount(5, $this->grabJson($I)['member']);
    }

    /**
     * @throws \Throwable
     */
    public function testConversationsShowLastMessageOfEachPlayer(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me_player');
        $friend = $this->createPlayer('friend_player');
        $other = $this->createPlayer('other_player');
        $this->createMessage($me, $friend, '2026-03-01 10:00');
        $lastWithFriend = $this->createMessage($friend, $me, '2026-03-01 12:00');
        $lastWithOther = $this->createMessage($me, $other, '2026-03-01 11:00');
        $this->createMessage($me, $me, '2026-03-01 13:00');
        $this->createMessage($friend, $other, '2026-03-01 14:00');

        $this->actAs($I, $me);
        $I->sendGet('/api/me/conversations');

        $I->seeResponseCodeIs(200);
        $data = $this->grabJson($I);
        $I->assertSame(['friend_player', 'other_player'], array_column(array_column($data, 'user'), 'nickname'));
        $I->assertSame($lastWithFriend->getPrivateMessageContent(), $data[0]['lastMessage']['content']);
        $I->assertSame($friend->getId(), $data[0]['lastMessage']['senderId']);
        $I->assertSame($lastWithOther->getPrivateMessageContent(), $data[1]['lastMessage']['content']);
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

    private function createFriendship(User $requester, User $addressee, friendshipStatusEnum $status): void
    {
        BeFriendFactory::createOne([
            'requester' => $requester,
            'addressee' => $addressee,
            'friendshipStatus' => $status,
            'requestedAt' => new \DateTimeImmutable(),
            'respondedAt' => friendshipStatusEnum::PENDING === $status ? null : new \DateTimeImmutable(),
        ]);
    }

    /**
     * @throws \DateMalformedStringException
     */
    private function createMessage(User $sender, User $receiver, string $sentAt): PrivateMessage
    {
        /** @var PrivateMessage $message */
        $message = PrivateMessageFactory::createOne([
            'sender' => $sender,
            'receiver' => $receiver,
            'privateMessageSentAt' => new \DateTimeImmutable($sentAt),
            'privateMessageReadAt' => null,
        ]);

        return $message;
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
