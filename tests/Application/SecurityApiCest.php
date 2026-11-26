<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Entity\BelongTo;
use App\Entity\Hunt;
use App\Entity\Team;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use App\Enum\riddleTypeEnum;
use App\Enum\rolesEnum;
use App\Enum\teamRolesEnum;
use App\Factory\BelongToFactory;
use App\Factory\HuntFactory;
use App\Factory\IncludeToFactory;
use App\Factory\RiddleFactory;
use App\Factory\TeamFactory;
use App\Factory\UserFactory;
use App\Tests\Support\ApplicationTester;
use Codeception\Attribute\Examples;
use Codeception\Example;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

final class SecurityApiCest
{
    public function testSuspendedAccountCannotLogIn(ApplicationTester $I): void
    {
        $this->createUser('active_player', rolesEnum::ROLE_PLAYER);
        $this->createUser('suspended_player', rolesEnum::ROLE_SUSPENDED);

        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/login_check', ['userEmail' => 'active_player@example.com', 'password' => 'password']);
        $I->seeResponseCodeIs(200);

        $I->sendPost('/api/login_check', ['userEmail' => 'suspended_player@example.com', 'password' => 'password']);
        $I->seeResponseCodeIs(401);
    }

    /**
     * @throws \Throwable
     */
    public function testSuspendedAccountTokenIsRejected(ApplicationTester $I): void
    {
        $this->actAs($I, $this->createUser('suspended_player', rolesEnum::ROLE_SUSPENDED));
        $I->sendGet('/api/me');

        $I->seeResponseCodeIs(401);
    }

    /**
     * @throws \Throwable
     */
    public function testPlayerCannotManageDesignTeams(ApplicationTester $I): void
    {
        $player = $this->createUser('player', rolesEnum::ROLE_PLAYER);
        $team = $this->createTeam();
        $membership = $this->createMembership($this->createUser('designer', rolesEnum::ROLE_DESIGNER), $team);

        $this->actAs($I, $player);
        $I->sendGet('/api/teams');
        $I->seeResponseCodeIs(403);
        $I->sendPost('/api/teams', ['teamName' => 'Pirates']);
        $I->seeResponseCodeIs(403);
        $I->sendPost('/api/belong_tos', [
            'userRelation' => '/api/users/'.$player->getId(),
            'team' => '/api/teams/'.$team->getId(),
            'teamRole' => teamRolesEnum::cases()[0]->value,
        ]);
        $I->seeResponseCodeIs(403);
        $this->sendMergePatch($I, '/api/belong_tos/'.$membership->getId());
        $I->seeResponseCodeIs(403);
    }

    /**
     * @throws \Throwable
     */
    public function testPlayerCannotCreateOrEditHunts(ApplicationTester $I): void
    {
        $player = $this->createUser('player', rolesEnum::ROLE_PLAYER);
        $hunt = $this->createHunt(huntStatusEnum::HUNT_PUBLISHED, $player);

        $this->actAs($I, $player);
        $I->sendPost('/api/hunts', ['huntTitle' => 'Pirates']);
        $I->seeResponseCodeIs(403);
        $this->sendMergePatch($I, '/api/hunts/'.$hunt->getId());
        $I->seeResponseCodeIs(403);
    }

    /**
     * @throws \Throwable
     */
    public function testPlayerOnlySeesPublishedHunts(ApplicationTester $I): void
    {
        $designer = $this->createUser('designer', rolesEnum::ROLE_DESIGNER);
        $published = $this->createHunt(huntStatusEnum::HUNT_PUBLISHED, $designer);
        $draft = $this->createHunt(huntStatusEnum::HUNT_DRAFT, $designer);
        $this->createHunt(huntStatusEnum::HUNT_ARCHIVED, $designer);

        $this->actAs($I, $this->createUser('player', rolesEnum::ROLE_PLAYER));
        $I->sendGet('/api/hunts');
        $I->assertSame([$published->getId()], array_column($this->grabJson($I)['member'], 'id'));
        $I->sendGet('/api/hunts', ['huntStatus' => huntStatusEnum::HUNT_DRAFT->value]);
        $I->assertSame([], $this->grabJson($I)['member']);
        $I->sendGet('/api/hunts/'.$draft->getId());
        $I->seeResponseCodeIs(404);

        $this->actAs($I, $designer);
        $I->sendGet('/api/hunts/'.$draft->getId());
        $I->seeResponseCodeIs(200);
    }

    /**
     * @param Example<int, string> $example
     *
     * @throws \Throwable
     */
    #[Examples('/api/riddles')]
    #[Examples('/api/choices')]
    #[Examples('/api/include_tos')]
    #[Examples('/api/locations')]
    public function testOnlyAdminsReadHuntContent(ApplicationTester $I, Example $example): void
    {
        $this->actAs($I, $this->createUser('player', rolesEnum::ROLE_PLAYER));
        $I->sendGet($example[0]);
        $I->seeResponseCodeIs(403);

        $this->actAs($I, $this->createUser('designer', rolesEnum::ROLE_DESIGNER));
        $I->sendGet($example[0]);
        $I->seeResponseCodeIs(403);

        $this->actAs($I, $this->createUser('admin', rolesEnum::ROLE_ADMIN));
        $I->sendGet($example[0]);
        $I->seeResponseCodeIs(200);
    }

    /**
     * @throws \Throwable
     */
    public function testPlayerCannotReadTeamMemberships(ApplicationTester $I): void
    {
        $this->actAs($I, $this->createUser('player', rolesEnum::ROLE_PLAYER));
        $I->sendGet('/api/belong_tos');

        $I->seeResponseCodeIs(403);
    }

    /**
     * @throws \Throwable
     */
    public function testDesignerOnlySeesPublishedAndOwnTeamHunts(ApplicationTester $I): void
    {
        $designer = $this->createUser('designer', rolesEnum::ROLE_DESIGNER);
        $team = $this->createTeam();
        $this->createMembership($designer, $team);
        $other = $this->createUser('other_designer', rolesEnum::ROLE_DESIGNER);
        $teamDraft = $this->createHunt(huntStatusEnum::HUNT_DRAFT, $other, $team);
        $ownDraft = $this->createHunt(huntStatusEnum::HUNT_DRAFT, $designer);
        $otherPublished = $this->createHunt(huntStatusEnum::HUNT_PUBLISHED, $other);
        $otherDraft = $this->createHunt(huntStatusEnum::HUNT_DRAFT, $other);

        $this->actAs($I, $designer);
        $I->sendGet('/api/hunts');
        $ids = array_column($this->grabJson($I)['member'], 'id');
        sort($ids);
        $expected = [$teamDraft->getId(), $ownDraft->getId(), $otherPublished->getId()];
        sort($expected);
        $I->assertSame($expected, $ids);
        $I->sendGet('/api/hunts/'.$otherDraft->getId());
        $I->seeResponseCodeIs(404);

        $this->actAs($I, $this->createUser('admin', rolesEnum::ROLE_ADMIN));
        $I->sendGet('/api/hunts/'.$otherDraft->getId());
        $I->seeResponseCodeIs(200);
    }

    /**
     * @throws \Throwable
     */
    public function testOnlyAdminsCreateDesignTeams(ApplicationTester $I): void
    {
        $this->actAs($I, $this->createUser('designer', rolesEnum::ROLE_DESIGNER));
        $I->sendPost('/api/teams', ['teamName' => 'Pirates']);

        $I->seeResponseCodeIs(403);
    }

    /**
     * @throws \Throwable
     */
    public function testDesignerCannotPlayOwnTeamHunt(ApplicationTester $I): void
    {
        $designer = $this->createUser('designer', rolesEnum::ROLE_DESIGNER);
        $team = $this->createTeam();
        $this->createMembership($designer, $team);
        $hunt = $this->createPlayableHunt($this->createUser('teammate', rolesEnum::ROLE_DESIGNER), $team);

        $this->actAs($I, $designer);
        $I->sendPost('/api/hunts/'.$hunt->getId().'/runs');

        $I->seeResponseCodeIs(403);
    }

    /**
     * @throws \Throwable
     */
    public function testDesignerCanPlayAnotherTeamHunt(ApplicationTester $I): void
    {
        $designer = $this->createUser('designer', rolesEnum::ROLE_DESIGNER);
        $this->createMembership($designer, $this->createTeam());
        $hunt = $this->createPlayableHunt($this->createUser('other_designer', rolesEnum::ROLE_DESIGNER), $this->createTeam());

        $this->actAs($I, $designer);
        $I->sendPost('/api/hunts/'.$hunt->getId().'/runs');

        $I->seeResponseCodeIs(201);
    }

    /**
     * @throws \Throwable
     */
    public function testUserListHidesRoles(ApplicationTester $I): void
    {
        $this->createUser('admin', rolesEnum::ROLE_ADMIN);

        $this->actAs($I, $this->createUser('player', rolesEnum::ROLE_PLAYER));
        $I->sendGet('/api/users');

        $I->seeResponseCodeIs(200);
        foreach ($this->grabJson($I)['member'] as $user) {
            $I->assertArrayNotHasKey('roles', $user);
        }
    }

    private function createUser(string $nickname, rolesEnum $role): User
    {
        /** @var User $user */
        $user = UserFactory::createOne([
            'userEmail' => $nickname.'@example.com',
            'userNickname' => $nickname,
            'roles' => [$role->value],
            'password' => 'password',
        ]);

        return $user;
    }

    private function createTeam(): Team
    {
        /** @var Team $team */
        $team = TeamFactory::createOne();

        return $team;
    }

    private function createMembership(User $user, Team $team): BelongTo
    {
        /** @var BelongTo $membership */
        $membership = BelongToFactory::createOne(['userRelation' => $user, 'team' => $team]);

        return $membership;
    }

    private function createHunt(huntStatusEnum $status, User $participant, ?Team $team = null): Hunt
    {
        /** @var Hunt $hunt */
        $hunt = HuntFactory::createOne([
            'huntStatus' => $status,
            'participant' => $participant,
            'team' => $team ?? $this->createTeam(),
        ]);

        return $hunt;
    }

    private function createPlayableHunt(User $participant, Team $team): Hunt
    {
        $hunt = $this->createHunt(huntStatusEnum::HUNT_PUBLISHED, $participant, $team);
        $riddle = RiddleFactory::createOne([
            'hunt' => $hunt,
            'location' => null,
            'riddleType' => riddleTypeEnum::RIDDLE_TYPE_TEXT,
        ]);
        IncludeToFactory::createOne(['hunt' => $hunt, 'riddle' => $riddle, 'riddlePosition' => 1]);

        return $hunt;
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

    private function sendMergePatch(ApplicationTester $I, string $url): void
    {
        $I->haveHttpHeader('Content-Type', 'application/merge-patch+json');
        $I->sendPatch($url, []);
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
