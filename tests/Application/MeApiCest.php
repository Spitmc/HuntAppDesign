<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Entity\Hunt;
use App\Entity\Run;
use App\Entity\User;
use App\Enum\rolesEnum;
use App\Factory\HuntFactory;
use App\Factory\RunFactory;
use App\Factory\UserFactory;
use App\Tests\Support\ApplicationTester;
use Codeception\Attribute\Examples;
use Codeception\Example;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

final class MeApiCest
{
    /**
     * @param Example<int, string> $example
     */
    #[Examples('/api/me')]
    #[Examples('/api/me/runs')]
    #[Examples('/api/me/score')]
    public function testProfileRoutesRequireAuthentication(ApplicationTester $I, Example $example): void
    {
        $I->haveHttpHeader('Accept', 'application/json');
        $I->amOnPage($example[0]);

        $I->seeResponseCodeIs(401);
    }

    /**
     * @throws \Throwable
     */
    public function testMeReturnsConnectedUserData(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $this->createPlayer('other@example.com', 'other_player');

        $data = $this->getJson($I, '/api/me', $me);

        $I->assertSame($me->getId(), $data['id']);
        $I->assertSame('me@example.com', $data['email']);
        $I->assertSame('me_player', $data['nickname']);
        $I->assertSame(rolesEnum::ROLE_PLAYER->value, $data['role']);
        $I->assertSame($me->getRegisteredAt()?->format(\DATE_ATOM), $data['registeredAt']);
    }

    /**
     * @throws \Throwable
     */
    public function testMyRunsOnlyContainsMyCompletedRuns(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $other = $this->createPlayer('other@example.com', 'other_player');
        $hunt = $this->createHunt($other);

        $olderRun = $this->createRun($me, $hunt, Run::STATUS_COMPLETED, '2026-03-01 10:00', '2026-03-01 11:00', 50);
        $newerRun = $this->createRun($me, $hunt, Run::STATUS_COMPLETED, '2026-04-01 10:00', '2026-04-01 11:00', 80);
        $this->createRun($me, $hunt, Run::STATUS_ONGOING, '2026-05-01 10:00', null, null);
        $this->createRun($me, $hunt, Run::STATUS_ABANDONED, '2026-05-02 10:00', '2026-05-02 10:30', 0);
        $this->createRun($other, $hunt, Run::STATUS_COMPLETED, '2026-05-03 10:00', '2026-05-03 11:00', 100);

        $data = $this->getJson($I, '/api/me/runs', $me);

        $I->assertCount(2, $data);
        $I->assertSame([$newerRun->getId(), $olderRun->getId()], array_column($data, 'id'));
        $I->assertSame(80, $data[0]['finalScore']);
        $I->assertSame($hunt->getId(), $data[0]['hunt']['id']);
    }

    /**
     * @throws \Throwable
     */
    public function testMyScoreReturnsStatisticsAndRanking(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $other = $this->createPlayer('other@example.com', 'other_player');
        $hunt = $this->createHunt($other);

        $this->createRun($me, $hunt, Run::STATUS_COMPLETED, '2026-03-01 10:00', '2026-03-01 10:30', 100);
        $this->createRun($me, $hunt, Run::STATUS_COMPLETED, '2026-04-01 10:00', '2026-04-01 10:45', 50);
        $this->createRun($me, $hunt, Run::STATUS_ONGOING, '2026-05-01 10:00', null, null);
        $this->createRun($other, $hunt, Run::STATUS_COMPLETED, '2026-05-03 10:00', '2026-05-03 11:00', 200);

        $data = $this->getJson($I, '/api/me/score', $me);

        $I->assertSame(['position' => 2, 'nickname' => 'me_player', 'score' => 150, 'completedHunts' => 2], $data['me']);
        $I->assertSame(['other_player', 'me_player'], array_column($data['ranking'], 'nickname'));
        $I->assertSame(2, $data['stats']['huntCount']);
        $I->assertSame(75, $data['stats']['playMinutes']);
    }

    /**
     * @throws \DateMalformedStringException
     */
    private function createPlayer(string $email, string $nickname): User
    {
        /** @var User $user */
        $user = UserFactory::createOne([
            'userEmail' => $email,
            'userNickname' => $nickname,
            'roles' => [rolesEnum::ROLE_PLAYER->value],
            'registeredAt' => new \DateTimeImmutable('2026-01-15 10:00:00'),
        ]);

        return $user;
    }

    private function createHunt(User $designer): Hunt
    {
        /** @var Hunt $hunt */
        $hunt = HuntFactory::createOne(['participant' => $designer]);

        return $hunt;
    }

    /**
     * @throws \DateMalformedStringException
     */
    private function createRun(User $player, Hunt $hunt, string $status, string $startedAt, ?string $endedAt, ?int $score): Run
    {
        /** @var Run $run */
        $run = RunFactory::createOne([
            'player' => $player,
            'hunt' => $hunt,
            'runStatus' => $status,
            'runStartedAt' => new \DateTimeImmutable($startedAt),
            'runEndedAt' => null !== $endedAt ? new \DateTimeImmutable($endedAt) : null,
            'finalScore' => $score,
        ]);

        return $run;
    }

    /**
     * @return array<mixed>
     *
     * @throws \Throwable
     */
    private function getJson(ApplicationTester $I, string $url, User $user): array
    {
        $token = $I->grabService(JWTTokenManagerInterface::class)->create($user);

        $I->haveHttpHeader('Authorization', 'Bearer '.$token);
        $I->haveHttpHeader('Accept', 'application/json');
        $I->amOnPage($url);
        $I->seeResponseCodeIs(200);

        return json_decode($I->grabPageSource(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
