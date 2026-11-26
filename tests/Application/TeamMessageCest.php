<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Entity\BelongTo;
use App\Entity\Message;
use App\Entity\Team;
use App\Entity\User;
use App\Enum\rolesEnum;
use App\Enum\teamRolesEnum;
use App\Factory\BelongToFactory;
use App\Factory\MessageFactory;
use App\Factory\TeamFactory;
use App\Factory\UserFactory;
use App\Tests\Support\ApplicationTester;

final class TeamMessageCest
{
    /**
     * @throws \Throwable
     */
    public function testAnonymousUserIsRedirectedToLogin(ApplicationTester $I): void
    {
        $team = $this->createTeam($this->createUser('owner'));

        $I->amOnPage('/team/'.$team->getId().'/messages');
        $I->seeInCurrentUrl('/login');
    }

    /**
     * @throws \Throwable
     */
    public function testPlayerCannotSeeMessages(ApplicationTester $I): void
    {
        $team = $this->createTeam($this->createUser('owner'));
        $this->login($I, $this->createUser('paul', rolesEnum::ROLE_PLAYER));

        $I->amOnPage('/team/'.$team->getId().'/messages');
        $I->seeResponseCodeIs(403);
    }

    /**
     * @throws \Throwable
     */
    public function testNonMemberCannotSeeMessages(ApplicationTester $I): void
    {
        $team = $this->createTeam($this->createUser('owner'));
        $this->login($I, $this->createUser('stranger'));

        $I->amOnPage('/team/'.$team->getId().'/messages');
        $I->seeResponseCodeIs(403);
    }

    /**
     * @throws \Throwable
     */
    public function testMemberSeesTeamMessagesOnlyAndThreadIsMarkedAsRead(ApplicationTester $I): void
    {
        $member = $this->createUser('member');
        $mate = $this->createUser('mate');
        $team = $this->createTeam($mate);
        $membership = $this->addMember($team, $member, teamRolesEnum::ROLE_VIEWER);
        $membership->setLastReadAt(new \DateTimeImmutable('2020-01-01'));
        $otherTeam = $this->createTeam($mate);
        MessageFactory::createOne(['team' => $team, 'sender' => $mate, 'messageContent' => 'Rendez-vous à la fontaine']);
        MessageFactory::createOne(['team' => $otherTeam, 'sender' => $mate, 'messageContent' => 'Message secret autre équipe']);

        $this->login($I, $member);
        $I->amOnPage('/team/'.$team->getId().'/messages');

        $I->seeResponseCodeIs(200);
        $I->see('Discussion de');
        $I->see('Rendez-vous à la fontaine');
        $I->see('mate');
        $I->dontSee('Message secret autre équipe');
        /** @var BelongTo $read */
        $read = $I->grabEntityFromRepository(BelongTo::class, ['id' => $membership->getId()]);
        $I->assertGreaterThan(new \DateTimeImmutable('2020-01-02'), $read->getLastReadAt());
    }

    /**
     * @throws \Throwable
     */
    public function testAdminCanReadDiscussionOfAnyTeam(ApplicationTester $I): void
    {
        $mate = $this->createUser('mate');
        $team = $this->createTeam($mate);
        MessageFactory::createOne(['team' => $team, 'sender' => $mate, 'messageContent' => 'Visible par l\'admin']);

        $this->login($I, $this->createUser('admin', rolesEnum::ROLE_ADMIN));
        $I->amOnPage('/team/'.$team->getId().'/messages');

        $I->seeResponseCodeIs(200);
        $I->see('Visible par l\'admin');
    }

    /**
     * @throws \Throwable
     */
    public function testTeamPageLinksToDiscussion(ApplicationTester $I): void
    {
        $member = $this->createUser('member');
        $team = $this->createTeam($member);

        $this->login($I, $member);
        $I->amOnPage('/team/'.$team->getId());
        $I->click('Discussion');

        $I->seeCurrentUrlEquals('/team/'.$team->getId().'/messages');
    }

    /**
     * @throws \Throwable
     */
    public function testMemberCanSendMessage(ApplicationTester $I): void
    {
        $member = $this->createUser('member');
        $team = $this->createTeam($member);

        $this->login($I, $member);
        $I->amOnPage('/team/'.$team->getId().'/messages');
        $I->submitForm('#team-message-form', ['team_message[messageContent]' => '  On part à 14h !  ']);

        $I->seeCurrentUrlEquals('/team/'.$team->getId().'/messages');
        $I->see('On part à 14h !');
        $I->seeInRepository(Message::class, [
            'messageContent' => 'On part à 14h !',
            'sender' => $member,
            'team' => $team,
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function testBlankMessageIsRejected(ApplicationTester $I): void
    {
        $member = $this->createUser('member');
        $team = $this->createTeam($member);

        $this->login($I, $member);
        $I->amOnPage('/team/'.$team->getId().'/messages');
        $I->submitForm('#team-message-form', ['team_message[messageContent]' => '   ']);

        $I->seeResponseCodeIs(422);
        $I->see('Le contenu du message est obligatoire.');
        $I->dontSeeInRepository(Message::class, ['team' => $team]);
    }

    /**
     * @throws \Throwable
     */
    public function testAuthorCanDeleteOwnMessageButNotOthers(ApplicationTester $I): void
    {
        $member = $this->createUser('member');
        $mate = $this->createUser('mate');
        $team = $this->createTeam($member);
        $this->addMember($team, $mate, teamRolesEnum::ROLE_EDITOR);
        $mineId = MessageFactory::createOne(['team' => $team, 'sender' => $member, 'messageContent' => 'À supprimer'])->getId();
        $theirsId = MessageFactory::createOne(['team' => $team, 'sender' => $mate, 'messageContent' => 'À garder'])->getId();

        $this->login($I, $member);
        $I->amOnPage('/team/'.$team->getId().'/messages');
        $I->dontSeeElement('#message-'.$theirsId.' form');
        $I->submitForm('#message-'.$mineId.' form', []);

        $I->see('Message supprimé.');
        $I->dontSeeInRepository(Message::class, ['id' => $mineId]);

        $I->sendPost('/team/'.$team->getId().'/messages/'.$theirsId.'/delete', ['_token' => 'invalid']);
        $I->seeResponseCodeIs(403);
        $I->seeInRepository(Message::class, ['id' => $theirsId]);
    }

    private function createUser(string $nickname, rolesEnum $role = rolesEnum::ROLE_DESIGNER): User
    {
        /** @var User $user */
        $user = UserFactory::createOne([
            'userEmail' => $nickname.'@example.com',
            'userNickname' => $nickname,
            'roles' => [$role->value],
        ]);

        return $user;
    }

    private function createTeam(User $owner): Team
    {
        /** @var Team $team */
        $team = TeamFactory::createOne(['teamName' => 'Les Explorateurs']);
        $this->addMember($team, $owner, teamRolesEnum::ROLE_OWNER);

        return $team;
    }

    private function addMember(Team $team, User $user, teamRolesEnum $role): BelongTo
    {
        /** @var BelongTo $membership */
        $membership = BelongToFactory::createOne(['team' => $team, 'userRelation' => $user, 'teamRole' => $role]);
        // The application may reuse this EntityManager: keep the inverse sides in sync too
        $team->addBelongTo($membership);
        $user->addBelongTo($membership);

        return $membership;
    }

    /**
     * @throws \Throwable
     */
    private function login(ApplicationTester $I, User $user): void
    {
        $I->amOnPage('/login');
        $I->submitForm('form', [
            '_username' => $user->getUserEmail(),
            '_password' => 'password',
            '_csrf_token' => $I->grabValueFrom('input[name="_csrf_token"]'),
        ]);
        $I->dontSeeInCurrentUrl('/login');
    }
}
