<?php

declare(strict_types=1);

namespace App\Tests\Application;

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
        $team = $this->createTeam();

        $I->stopFollowingRedirects();
        $I->amOnPage('/team/'.$team->getId().'/messages');
        $I->seeResponseCodeIsRedirection();
        $I->seeHttpHeader('Location', '/login');
    }

    /**
     * @throws \Throwable
     */
    public function testNonMemberCannotSeeMessages(ApplicationTester $I): void
    {
        $team = $this->createTeam();
        $this->login($I, $this->createPlayer('stranger'));

        $I->amOnPage('/team/'.$team->getId().'/messages');
        $I->seeResponseCodeIs(403);
    }

    /**
     * @throws \Throwable
     */
    public function testMemberSeesTeamMessagesOnly(ApplicationTester $I): void
    {
        $member = $this->createPlayer('member');
        $mate = $this->createPlayer('mate');
        $team = $this->createTeam($member, $mate);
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
    }

    /**
     * @throws \Throwable
     */
    public function testMemberCanSendMessage(ApplicationTester $I): void
    {
        $member = $this->createPlayer('member');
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
        $member = $this->createPlayer('member');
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
        $member = $this->createPlayer('member');
        $mate = $this->createPlayer('mate');
        $team = $this->createTeam($member, $mate);
        $mine = MessageFactory::createOne(['team' => $team, 'sender' => $member, 'messageContent' => 'À supprimer']);
        $theirs = MessageFactory::createOne(['team' => $team, 'sender' => $mate, 'messageContent' => 'À garder']);
        $mineId = $mine->getId();
        $theirsId = $theirs->getId();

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

    private function createTeam(User ...$members): Team
    {
        /** @var Team $team */
        $team = TeamFactory::createOne(['teamName' => 'Les Explorateurs']);
        foreach ($members as $member) {
            BelongToFactory::createOne([
                'userRelation' => $member,
                'team' => $team,
                'teamRole' => teamRolesEnum::cases()[0],
            ]);
        }

        return $team;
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
