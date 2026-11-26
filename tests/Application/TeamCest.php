<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Entity\BelongTo;
use App\Entity\Hunt;
use App\Entity\Team;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use App\Enum\rolesEnum;
use App\Enum\teamRolesEnum;
use App\Factory\BelongToFactory;
use App\Factory\HuntFactory;
use App\Factory\LocationFactory;
use App\Factory\TeamFactory;
use App\Tests\Support\ApplicationTester;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class TeamCest
{
    private function createUser(ApplicationTester $I, string $nickname, rolesEnum $role = rolesEnum::ROLE_DESIGNER): User
    {
        $entityManager = $I->grabService(ManagerRegistry::class)->getManager();

        $user = new User();
        $user->setUserEmail($nickname.'@example.com');
        $user->setUserNickname($nickname);
        $user->setRoles([$role->value]);
        $user->setPassword($I->grabService(UserPasswordHasherInterface::class)->hashPassword($user, 'password'));
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }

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

    private function createTeam(string $name, User $member, teamRolesEnum $role): Team
    {
        $team = TeamFactory::createOne(['teamName' => $name]);
        $this->addMember($team, $member, $role);

        return $team;
    }

    private function addMember(Team $team, User $user, teamRolesEnum $role): BelongTo
    {
        $membership = BelongToFactory::createOne(['team' => $team, 'userRelation' => $user, 'teamRole' => $role]);
        // The application may reuse this EntityManager: keep the inverse sides in sync too
        $team->addBelongTo($membership);
        $user->addBelongTo($membership);

        return $membership;
    }

    public function anonymousUserIsSentToLogin(ApplicationTester $I): void
    {
        $I->amOnPage('/team');
        $I->seeInCurrentUrl('/login');
    }

    public function playerCannotOpenTheTeamPages(ApplicationTester $I): void
    {
        $this->login($I, $this->createUser($I, 'paul', rolesEnum::ROLE_PLAYER));

        $I->amOnPage('/team');
        $I->seeResponseCodeIs(403);
    }

    public function indexListsOnlyMyTeams(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $other = $this->createUser($I, 'bob');
        $this->createTeam('Équipe Alice', $me, teamRolesEnum::ROLE_EDITOR);
        $this->createTeam('Équipe Bob', $other, teamRolesEnum::ROLE_OWNER);

        $this->login($I, $me);
        $I->amOnPage('/team');

        $I->see('Mes équipes', 'h1');
        $I->see('Équipe Alice');
        $I->see('Éditeur');
        $I->dontSee('Équipe Bob');
    }

    public function creatorBecomesOwner(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $this->login($I, $me);

        $I->amOnPage('/team/create');
        $I->submitForm('form[name="team_form"]', [
            'team_form[teamName]' => 'Les Énigmatiques',
            'team_form[teamDescription]' => 'Équipe de test',
        ]);

        $I->seeCurrentUrlMatches('#/team/\d+$#');
        $I->see('Les Énigmatiques', 'h1');
        $I->see('Votre rôle : Propriétaire');
        $team = $I->grabEntityFromRepository(Team::class, ['teamName' => 'Les Énigmatiques']);
        $I->seeInRepository(BelongTo::class, ['team' => $team, 'userRelation' => $me, 'teamRole' => teamRolesEnum::ROLE_OWNER]);
    }

    public function teamNameIsRequired(ApplicationTester $I): void
    {
        $this->login($I, $this->createUser($I, 'alice'));

        $I->amOnPage('/team/create');
        $I->submitForm('form[name="team_form"]', ['team_form[teamName]' => '']);

        $I->seeInCurrentUrl('/team/create');
        $I->see('Le nom de l\'équipe est obligatoire.');
        $I->dontSeeInRepository(Team::class, ['teamName' => '']);
    }

    public function nonMemberCannotSeeTheTeam(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $team = $this->createTeam('Équipe Bob', $this->createUser($I, 'bob'), teamRolesEnum::ROLE_OWNER);

        $this->login($I, $me);
        $I->amOnPage('/team/'.$team->getId());
        $I->seeResponseCodeIs(403);
    }

    public function viewerCanSeeButNotEdit(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $team = $this->createTeam('Équipe Bob', $this->createUser($I, 'bob'), teamRolesEnum::ROLE_OWNER);
        $this->addMember($team, $me, teamRolesEnum::ROLE_VIEWER);

        $this->login($I, $me);
        $I->amOnPage('/team/'.$team->getId());
        $I->seeResponseCodeIs(200);
        $I->see('bob');
        $I->dontSeeElement('form[name="team_member_form"]');
        $I->dontSeeLink('Modifier');

        $I->amOnPage('/team/'.$team->getId().'/edit');
        $I->seeResponseCodeIs(403);
    }

    public function editorCanEditButNotManageMembers(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $team = $this->createTeam('Ancien nom', $this->createUser($I, 'bob'), teamRolesEnum::ROLE_OWNER);
        $this->addMember($team, $me, teamRolesEnum::ROLE_EDITOR);

        $this->login($I, $me);
        $I->amOnPage('/team/'.$team->getId().'/edit');
        $I->submitForm('form[name="team_form"]', ['team_form[teamName]' => 'Nouveau nom']);

        $I->seeCurrentUrlEquals('/team/'.$team->getId());
        $I->see('Nouveau nom', 'h1');
        $I->dontSeeElement('form[name="team_member_form"]');
    }

    public function ownerCanAddChangeAndRemoveMembers(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $bob = $this->createUser($I, 'bob');
        $team = $this->createTeam('Équipe Alice', $me, teamRolesEnum::ROLE_OWNER);

        $this->login($I, $me);
        $I->amOnPage('/team/'.$team->getId());
        $I->submitForm('form[name="team_member_form"]', [
            'team_member_form[member]' => 'bob',
            'team_member_form[teamRole]' => teamRolesEnum::ROLE_EDITOR->value,
        ]);
        $I->see('bob a été ajouté à l\'équipe.');
        $I->seeInRepository(BelongTo::class, ['team' => $team, 'userRelation' => $bob, 'teamRole' => teamRolesEnum::ROLE_EDITOR]);

        /** @var BelongTo $membership */
        $membership = $I->grabEntityFromRepository(BelongTo::class, ['team' => $team, 'userRelation' => $bob]);
        $I->submitForm('form[action$="/members/'.$membership->getId().'/role"]', ['teamRole' => teamRolesEnum::ROLE_VIEWER->value]);
        $I->see('bob est maintenant lecteur.');

        $I->submitForm('form[action$="/members/'.$membership->getId().'/remove"]', []);
        $I->see('bob a été retiré de l\'équipe.');
        $I->dontSeeInRepository(BelongTo::class, ['team' => $team, 'userRelation' => $bob]);
    }

    public function unknownUserCannotBeAdded(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $team = $this->createTeam('Équipe Alice', $me, teamRolesEnum::ROLE_OWNER);

        $this->login($I, $me);
        $I->amOnPage('/team/'.$team->getId());
        $I->submitForm('form[name="team_member_form"]', ['team_member_form[member]' => 'personne']);

        $I->see('Aucun utilisateur ne correspond à « personne ».');
    }

    public function playerCannotBeAdded(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $player = $this->createUser($I, 'paul', rolesEnum::ROLE_PLAYER);
        $team = $this->createTeam('Équipe Alice', $me, teamRolesEnum::ROLE_OWNER);

        $this->login($I, $me);
        $I->amOnPage('/team/'.$team->getId());
        $I->submitForm('form[name="team_member_form"]', ['team_member_form[member]' => 'paul@example.com']);

        $I->see('paul n\'est pas concepteur');
        $I->dontSeeInRepository(BelongTo::class, ['team' => $team, 'userRelation' => $player]);
    }

    public function memberCannotBeAddedTwice(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $team = $this->createTeam('Équipe Alice', $me, teamRolesEnum::ROLE_OWNER);
        $this->addMember($team, $this->createUser($I, 'bob'), teamRolesEnum::ROLE_VIEWER);

        $this->login($I, $me);
        $I->amOnPage('/team/'.$team->getId());
        $I->submitForm('form[name="team_member_form"]', ['team_member_form[member]' => 'bob']);

        $I->see('bob fait déjà partie de l\'équipe.');
    }

    public function ownerCannotManageAnotherTeamsMember(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $myTeam = $this->createTeam('Équipe Alice', $me, teamRolesEnum::ROLE_OWNER);
        $otherTeam = $this->createTeam('Équipe Bob', $this->createUser($I, 'bob'), teamRolesEnum::ROLE_OWNER);
        /** @var BelongTo $bobMembership */
        $bobMembership = $I->grabEntityFromRepository(BelongTo::class, ['team' => $otherTeam]);

        // Alice owns her team, but the member id in the URL belongs to Bob's team
        $this->login($I, $me);
        $I->sendPost('/team/'.$myTeam->getId().'/members/'.$bobMembership->getId().'/remove');

        $I->seeResponseCodeIs(404);
        $I->seeInRepository(BelongTo::class, ['id' => $bobMembership->getId()]);
    }

    public function lastOwnerCannotLeaveNorBeDemoted(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $team = $this->createTeam('Équipe Alice', $me, teamRolesEnum::ROLE_OWNER);
        /** @var BelongTo $myMembership */
        $myMembership = $I->grabEntityFromRepository(BelongTo::class, ['team' => $team, 'userRelation' => $me]);

        $this->login($I, $me);
        $I->amOnPage('/team/'.$team->getId());
        $I->submitForm('form[action$="/members/'.$myMembership->getId().'/role"]', ['teamRole' => teamRolesEnum::ROLE_VIEWER->value]);
        $I->see('L\'équipe doit garder au moins un propriétaire.');

        $I->submitForm('form[action$="/leave"]', []);
        $I->see('Vous êtes le dernier propriétaire');
        $I->seeInRepository(BelongTo::class, ['team' => $team, 'userRelation' => $me, 'teamRole' => teamRolesEnum::ROLE_OWNER]);
    }

    public function memberCanLeaveTheTeam(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $team = $this->createTeam('Équipe Bob', $this->createUser($I, 'bob'), teamRolesEnum::ROLE_OWNER);
        $this->addMember($team, $me, teamRolesEnum::ROLE_EDITOR);

        $this->login($I, $me);
        $I->amOnPage('/team/'.$team->getId());
        $I->submitForm('form[action$="/leave"]', []);

        $I->seeCurrentUrlEquals('/team');
        $I->see('Vous avez quitté l\'équipe Équipe Bob.');
        $I->dontSeeInRepository(BelongTo::class, ['team' => $team, 'userRelation' => $me]);
    }

    public function ownerCanDeleteTheTeamAndKeepsItsHunts(ApplicationTester $I): void
    {
        $me = $this->createUser($I, 'alice');
        $team = $this->createTeam('Équipe Alice', $me, teamRolesEnum::ROLE_OWNER);
        $teamId = $team->getId();
        $team->addHunt(HuntFactory::createOne([
            'participant' => $me,
            'team' => $team,
            'location' => LocationFactory::createOne(),
            'huntStatus' => huntStatusEnum::HUNT_DRAFT,
            'huntTitle' => 'Chasse de l\'équipe',
        ]));

        $this->login($I, $me);
        $I->amOnPage('/team/'.$teamId);
        $I->submitForm('form[action$="/delete"]', []);

        $I->seeCurrentUrlEquals('/team');
        $I->see('L\'équipe a été supprimée.');
        $I->dontSeeInRepository(Team::class, ['id' => $teamId]);
        $I->seeInRepository(Hunt::class, ['huntTitle' => 'Chasse de l\'équipe', 'team' => null]);
    }
}
