<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Entity\Clan;
use App\Entity\Hunt;
use App\Entity\Run;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use App\Enum\rolesEnum;
use App\Factory\ClanFactory;
use App\Factory\HuntFactory;
use App\Factory\JoinClanFactory;
use App\Factory\RunFactory;
use App\Factory\UserFactory;
use App\Tests\Support\ApplicationTester;
use Codeception\Attribute\Examples;
use Codeception\Example;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

final class RankingApiCest
{
    /**
     * @param Example<int, string> $example
     */
    #[Examples('/api/rankings/players')]
    #[Examples('/api/rankings/clans')]
    #[Examples('/api/hunts/1/score')]
    public function testRankingRoutesRequireAuthentication(ApplicationTester $I, Example $example): void
    {
        $I->haveHttpHeader('Accept', 'application/json');
        $I->amOnPage($example[0]);

        $I->seeResponseCodeIs(401);
    }

    /**
     * @throws \Throwable
     */
    public function testPlayerRankingCountsBestCompletedRunPerHunt(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $alice = $this->createPlayer('alice@example.com', 'alice');
        $bob = $this->createPlayer('bob@example.com', 'bob');
        $firstHunt = $this->createHunt();
        $secondHunt = $this->createHunt();

        // Replaying a hunt keeps the best run only: 80 + 30 = 110, not 130.
        $this->createRun($alice, $firstHunt, Run::STATUS_COMPLETED, 50);
        $this->createRun($alice, $firstHunt, Run::STATUS_COMPLETED, 80);
        $this->createRun($alice, $secondHunt, Run::STATUS_COMPLETED, 30);
        // Same score as alice: ties are sorted by nickname.
        $this->createRun($bob, $firstHunt, Run::STATUS_COMPLETED, 110);
        // Runs that are not completed do not count.
        $this->createRun($bob, $secondHunt, Run::STATUS_ONGOING, null);
        $this->createRun($me, $firstHunt, Run::STATUS_ABANDONED, 500);
        $this->createRun($me, $secondHunt, Run::STATUS_COMPLETED, 40);

        $data = $this->getJson($I, '/api/rankings/players', $me);

        $I->assertSame([
            ['position' => 1, 'userId' => $alice->getId(), 'nickname' => 'alice', 'score' => 110, 'completedHunts' => 2],
            ['position' => 2, 'userId' => $bob->getId(), 'nickname' => 'bob', 'score' => 110, 'completedHunts' => 1],
            ['position' => 3, 'userId' => $me->getId(), 'nickname' => 'me_player', 'score' => 40, 'completedHunts' => 1],
        ], $data['ranking']);
        $I->assertSame(3, $data['me']['position']);
    }

    /**
     * @throws \Throwable
     */
    public function testPlayerRankingIsLimitedToTopPlayers(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $hunt = $this->createHunt();

        for ($i = 1; $i <= 11; ++$i) {
            $this->createRun($this->createPlayer("player$i@example.com", "player_$i"), $hunt, Run::STATUS_COMPLETED, 100 + $i);
        }
        $this->createRun($me, $hunt, Run::STATUS_COMPLETED, 1);

        $data = $this->getJson($I, '/api/rankings/players', $me);

        $I->assertCount(10, $data['ranking']);
        $I->assertSame('player_11', $data['ranking'][0]['nickname']);
        $I->assertSame(['position' => 12, 'userId' => $me->getId(), 'nickname' => 'me_player', 'score' => 1, 'completedHunts' => 1], $data['me']);
    }

    /**
     * @throws \Throwable
     */
    public function testPlayerWithoutCompletedRunIsAfterRankedPlayers(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $this->createRun($this->createPlayer('alice@example.com', 'alice'), $this->createHunt(), Run::STATUS_COMPLETED, 10);

        $data = $this->getJson($I, '/api/rankings/players', $me);

        $I->assertSame(['position' => 2, 'userId' => $me->getId(), 'nickname' => 'me_player', 'score' => 0, 'completedHunts' => 0], $data['me']);
    }

    /**
     * @throws \Throwable
     */
    public function testClanRankingAddsUpBestRunsPlayedOnBehalfOfClan(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $alice = $this->createPlayer('alice@example.com', 'alice');
        $bob = $this->createPlayer('bob@example.com', 'bob');
        $wolves = $this->createClan('Wolves');
        $foxes = $this->createClan('Foxes');
        $this->joinClan($me, $foxes);
        $hunt = $this->createHunt();

        // Each member brings their best run on the hunt: 70 + 50 = 120.
        $this->createRun($alice, $hunt, Run::STATUS_COMPLETED, 40, $wolves);
        $this->createRun($alice, $hunt, Run::STATUS_COMPLETED, 70, $wolves);
        $this->createRun($bob, $hunt, Run::STATUS_COMPLETED, 50, $wolves);
        $this->createRun($me, $hunt, Run::STATUS_COMPLETED, 90, $foxes);
        // Runs played without a clan or not completed do not count.
        $this->createRun($bob, $this->createHunt(), Run::STATUS_COMPLETED, 500);
        $this->createRun($me, $this->createHunt(), Run::STATUS_ABANDONED, 500, $foxes);

        $data = $this->getJson($I, '/api/rankings/clans', $me);

        $I->assertSame([
            ['position' => 1, 'clanId' => $wolves->getId(), 'name' => 'Wolves', 'score' => 120],
            ['position' => 2, 'clanId' => $foxes->getId(), 'name' => 'Foxes', 'score' => 90],
        ], $data['ranking']);
        $I->assertSame(['position' => 2, 'clanId' => $foxes->getId(), 'name' => 'Foxes', 'score' => 90], $data['myClan']);
    }

    /**
     * @throws \Throwable
     */
    public function testClanRankingWithoutClan(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $this->createRun($me, $this->createHunt(), Run::STATUS_COMPLETED, 90);

        $data = $this->getJson($I, '/api/rankings/clans', $me);

        $I->assertSame([], $data['ranking']);
        $I->assertNull($data['myClan']);
    }

    /**
     * @throws \Throwable
     */
    public function testHuntScoreCountsBestRunsOfThisHuntOnly(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $alice = $this->createPlayer('alice@example.com', 'alice');
        $bob = $this->createPlayer('bob@example.com', 'bob');
        $wolves = $this->createClan('Wolves');
        $foxes = $this->createClan('Foxes');
        $this->joinClan($me, $foxes);
        $hunt = $this->createHunt();

        // Each member brings their best run on the hunt: 60 + 25 = 85, not 105.
        $this->createRun($alice, $hunt, Run::STATUS_COMPLETED, 60, $wolves);
        $this->createRun($alice, $hunt, Run::STATUS_COMPLETED, 20, $wolves);
        $this->createRun($bob, $hunt, Run::STATUS_COMPLETED, 25, $wolves);
        $this->createRun($me, $hunt, Run::STATUS_COMPLETED, 30, $foxes);
        // Runs of other hunts do not count.
        $this->createRun($me, $this->createHunt(), Run::STATUS_COMPLETED, 1000, $foxes);

        $data = $this->getJson($I, '/api/hunts/'.$hunt->getId().'/score', $me);

        $I->assertSame([
            ['position' => 1, 'name' => 'alice', 'score' => 60],
            ['position' => 2, 'name' => 'me_player', 'score' => 30],
            ['position' => 3, 'name' => 'bob', 'score' => 25],
        ], $data['players']);
        $I->assertSame(['position' => 2, 'name' => 'me_player', 'score' => 30], $data['myPlayer']);
        $I->assertSame([
            ['position' => 1, 'name' => 'Wolves', 'score' => 85],
            ['position' => 2, 'name' => 'Foxes', 'score' => 30],
        ], $data['clans']);
        $I->assertSame(['position' => 2, 'name' => 'Foxes', 'score' => 30], $data['myClan']);
    }

    /**
     * @throws \Throwable
     */
    public function testHuntScoreShowsTopThreeClans(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $myClan = $this->createClan('Clan 4');
        $this->joinClan($me, $myClan);
        $hunt = $this->createHunt();

        for ($i = 1; $i <= 3; ++$i) {
            $this->createRun($this->createPlayer("player$i@example.com", "player_$i"), $hunt, Run::STATUS_COMPLETED, 100 - $i, $this->createClan("Clan $i"));
        }
        $this->createRun($me, $hunt, Run::STATUS_COMPLETED, 10, $myClan);

        $data = $this->getJson($I, '/api/hunts/'.$hunt->getId().'/score', $me);

        $I->assertSame(['Clan 1', 'Clan 2', 'Clan 3'], array_column($data['clans'], 'name'));
        $I->assertSame(['position' => 4, 'name' => 'Clan 4', 'score' => 10], $data['myClan']);
    }

    /**
     * @throws \Throwable
     */
    public function testHuntScoreWithoutCompletedRun(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $this->joinClan($me, $this->createClan('Foxes'));
        $hunt = $this->createHunt();
        $this->createRun($me, $hunt, Run::STATUS_ONGOING, null);

        $data = $this->getJson($I, '/api/hunts/'.$hunt->getId().'/score', $me);

        $I->assertSame(['players' => [], 'myPlayer' => null, 'clans' => [], 'myClan' => null], $data);
    }

    /**
     * @param Example<int, string> $example
     *
     * @throws \Throwable
     */
    #[Examples('HUNT_DRAFT')]
    #[Examples('HUNT_ARCHIVED')]
    public function testHuntScoreOfUnpublishedHuntIsNotFound(ApplicationTester $I, Example $example): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');
        $hunt = $this->createHunt(huntStatusEnum::from($example[0]));

        $this->sendAuthenticatedRequest($I, '/api/hunts/'.$hunt->getId().'/score', $me);

        $I->seeResponseCodeIs(404);
    }

    /**
     * @throws \Throwable
     */
    public function testHuntScoreOfUnknownHuntIsNotFound(ApplicationTester $I): void
    {
        $me = $this->createPlayer('me@example.com', 'me_player');

        $this->sendAuthenticatedRequest($I, '/api/hunts/999999/score', $me);

        $I->seeResponseCodeIs(404);
    }

    private function createPlayer(string $email, string $nickname): User
    {
        /** @var User $user */
        $user = UserFactory::createOne([
            'userEmail' => $email,
            'userNickname' => $nickname,
            'roles' => [rolesEnum::ROLE_PLAYER->value],
        ]);

        return $user;
    }

    private function createHunt(huntStatusEnum $status = huntStatusEnum::HUNT_PUBLISHED): Hunt
    {
        /** @var Hunt $hunt */
        $hunt = HuntFactory::createOne(['huntStatus' => $status]);

        return $hunt;
    }

    private function createClan(string $name): Clan
    {
        /** @var Clan $clan */
        $clan = ClanFactory::createOne(['clanName' => $name]);

        return $clan;
    }

    private function joinClan(User $user, Clan $clan): void
    {
        JoinClanFactory::createOne(['userRelation' => $user, 'clan' => $clan]);
    }

    /**
     * @throws \DateMalformedStringException
     */
    private function createRun(User $player, Hunt $hunt, string $status, ?int $score, ?Clan $clan = null): void
    {
        RunFactory::createOne([
            'player' => $player,
            'hunt' => $hunt,
            'clan' => $clan,
            'runStatus' => $status,
            'runStartedAt' => new \DateTimeImmutable('2026-03-01 10:00'),
            'runEndedAt' => Run::STATUS_ONGOING !== $status ? new \DateTimeImmutable('2026-03-01 11:00') : null,
            'finalScore' => $score,
        ]);
    }

    /**
     * @throws \Throwable
     */
    private function sendAuthenticatedRequest(ApplicationTester $I, string $url, User $user): void
    {
        $token = $I->grabService(JWTTokenManagerInterface::class)->create($user);

        $I->haveHttpHeader('Authorization', 'Bearer '.$token);
        $I->haveHttpHeader('Accept', 'application/json');
        $I->amOnPage($url);
    }

    /**
     * @return array<mixed>
     *
     * @throws \Throwable
     */
    private function getJson(ApplicationTester $I, string $url, User $user): array
    {
        $this->sendAuthenticatedRequest($I, $url, $user);
        $I->seeResponseCodeIs(200);

        return json_decode($I->grabPageSource(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
