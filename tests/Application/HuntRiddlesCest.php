<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Entity\Hunt;
use App\Entity\IncludeTo;
use App\Entity\Run;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use App\Enum\rolesEnum;
use App\Factory\HuntFactory;
use App\Factory\LocationFactory;
use App\Factory\RunFactory;
use App\Factory\TeamFactory;
use App\Tests\Support\ApplicationTester;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class HuntRiddlesCest
{
    private ?User $designer = null;

    /**
     * @throws \Throwable
     */
    private function getDesigner(ApplicationTester $I): User
    {
        if (null !== $this->designer) {
            return $this->designer;
        }

        $entityManager = $I->grabService(ManagerRegistry::class)->getManager();
        $designer = $entityManager->getRepository(User::class)->findOneBy(['userEmail' => 'designer@example.com']);

        if (null === $designer) {
            $designer = new User();
            $designer->setUserEmail('designer@example.com');
            $designer->setUserNickname('designer_test');
            $designer->setRoles([rolesEnum::ROLE_DESIGNER->value]);
            $designer->setPassword($I->grabService(UserPasswordHasherInterface::class)->hashPassword($designer, 'password'));
            $entityManager->persist($designer);
            $entityManager->flush();
        }

        $this->designer = $designer;

        return $this->designer;
    }

    /**
     * @throws \Throwable
     */
    private function loginDesigner(ApplicationTester $I): void
    {
        $this->getDesigner($I);

        $I->amOnPage('/login');
        $I->submitForm('form', [
            '_username' => 'designer@example.com',
            '_password' => 'password',
            '_csrf_token' => $I->grabValueFrom('input[name="_csrf_token"]'),
        ]);
        $I->dontSeeInCurrentUrl('/login');
    }

    /**
     * @throws \Throwable
     */
    public function _before(ApplicationTester $I): void
    {
        // The Cest instance is shared between tests, but the database is rolled back after each one:
        // drop the cached designer so it is re-created in the current test's transaction.
        $this->designer = null;
        $this->loginDesigner($I);
    }

    /**
     * @throws \Throwable
     */
    public function testHuntsListPageIsAccessibleToLoggedInDesigner(ApplicationTester $I): void
    {
        $team = TeamFactory::createOne();
        $location = LocationFactory::createOne();
        HuntFactory::createOne([
            'participant' => $this->getDesigner($I),
            'team' => $team,
            'location' => $location,
            'huntStatus' => huntStatusEnum::HUNT_DRAFT,
            'huntTitle' => 'Chasse à modifier',
        ]);

        $I->amOnPage('/hunt');
        $I->seeInCurrentUrl('/hunt');
        $I->see('Liste des chasses');
        $I->see('Chasse à modifier');
    }

    /**
     * @throws \Throwable
     */
    public function testDesignerCanCreateDraftHunt(ApplicationTester $I): void
    {
        $I->amOnPage('/hunt/create');
        $I->fillField('hunt_form[huntTitle]', 'Chasse de test');
        $I->fillField('hunt_form[huntDescription]', 'Description de test');
        $I->fillField('hunt_form[huntEstimatedMinutes]', '60');
        $I->selectOption('hunt_form[difficultyLevel]', 'DIFFICULTY_EASY');
        $I->submitForm('form', [
            'hunt_form[huntTitle]' => 'Chasse de test',
            'hunt_form[huntDescription]' => 'Description de test',
            'hunt_form[huntEstimatedMinutes]' => '60',
            'hunt_form[difficultyLevel]' => 'DIFFICULTY_EASY',
        ]);

        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('Chasse de test');
    }

    /**
     * @throws \Throwable
     */
    public function testDesignerCanAddTextRiddleToHunt(ApplicationTester $I): void
    {
        $I->amOnPage('/hunt/create');
        $I->fillField('hunt_form[huntTitle]', 'Chasse avec énigme texte');
        $I->fillField('hunt_form[huntEstimatedMinutes]', '60');
        $I->selectOption('hunt_form[difficultyLevel]', 'DIFFICULTY_EASY');
        $I->submitForm('form', [
            'hunt_form[huntTitle]' => 'Chasse avec énigme texte',
            'hunt_form[huntEstimatedMinutes]' => '60',
            'hunt_form[difficultyLevel]' => 'DIFFICULTY_EASY',
            'hunt_form[riddles][0][riddleType]' => 'RIDDLE_TYPE_TEXT',
            'hunt_form[riddles][0][riddleTitle]' => 'Énigme texte',
            'hunt_form[riddles][0][riddleStatement]' => 'Quel est le bon mot ?',
            'hunt_form[riddles][0][expectedAnswer]' => 'secret',
            'hunt_form[riddles][0][riddlePoints]' => '10',
            'hunt_form[riddles][0][riddleEstimatedMinutes]' => '5',
        ]);

        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('Chasse avec énigme texte');

        // The riddle order must be saved, otherwise no run can start on this hunt.
        $hunt = $I->grabEntityFromRepository(Hunt::class, ['huntTitle' => 'Chasse avec énigme texte']);
        $I->seeInRepository(IncludeTo::class, ['hunt' => $hunt, 'riddlePosition' => 1]);
    }

    /**
     * @throws \Throwable
     */
    public function testDesignerCanAddQcmRiddleToHunt(ApplicationTester $I): void
    {
        $I->amOnPage('/hunt/create');
        $I->fillField('hunt_form[huntTitle]', 'Chasse avec énigme QCM');
        $I->fillField('hunt_form[huntEstimatedMinutes]', '60');
        $I->selectOption('hunt_form[difficultyLevel]', 'DIFFICULTY_EASY');
        $I->submitForm('form', [
            'hunt_form[huntTitle]' => 'Chasse avec énigme QCM',
            'hunt_form[huntEstimatedMinutes]' => '60',
            'hunt_form[difficultyLevel]' => 'DIFFICULTY_EASY',
            'hunt_form[riddles][0][riddleType]' => 'RIDDLE_TYPE_MCQ',
            'hunt_form[riddles][0][riddleTitle]' => 'Énigme QCM',
            'hunt_form[riddles][0][riddleStatement]' => 'Quelle couleur ?',
            'hunt_form[riddles][0][riddlePoints]' => '15',
            'hunt_form[riddles][0][riddleEstimatedMinutes]' => '7',
            'hunt_form[riddles][0][choices][0][choiceLabel]' => 'Rouge',
            'hunt_form[riddles][0][choices][0][isCorrect]' => '1',
            'hunt_form[riddles][0][choices][1][choiceLabel]' => 'Bleu',
            'hunt_form[riddles][0][choices][2][choiceLabel]' => 'Vert',
        ]);

        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('Chasse avec énigme QCM');
    }

    /**
     * @throws \Throwable
     */
    public function testDesignerCanAddGpsRiddleToHunt(ApplicationTester $I): void
    {
        $location = LocationFactory::createOne();

        $I->amOnPage('/hunt/create');
        $I->fillField('hunt_form[huntTitle]', 'Chasse avec énigme GPS');
        $I->fillField('hunt_form[huntEstimatedMinutes]', '60');
        $I->selectOption('hunt_form[difficultyLevel]', 'DIFFICULTY_EASY');
        $I->submitForm('form', [
            'hunt_form[huntTitle]' => 'Chasse avec énigme GPS',
            'hunt_form[huntEstimatedMinutes]' => '60',
            'hunt_form[difficultyLevel]' => 'DIFFICULTY_EASY',
            'hunt_form[riddles][0][riddleType]' => 'RIDDLE_TYPE_GPS',
            'hunt_form[riddles][0][riddleTitle]' => 'Énigme GPS',
            'hunt_form[riddles][0][riddleStatement]' => 'Où est le point de départ ?',
            'hunt_form[riddles][0][location]' => (string) $location->getId(),
            'hunt_form[riddles][0][toleranceRadiusMeters]' => '20',
            'hunt_form[riddles][0][riddlePoints]' => '20',
            'hunt_form[riddles][0][riddleEstimatedMinutes]' => '10',
        ]);

        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('Chasse avec énigme GPS');
    }

    /**
     * @throws \Throwable
     */
    public function testDesignerCanEditDraftHunt(ApplicationTester $I): void
    {
        $team = TeamFactory::createOne();
        $location = LocationFactory::createOne();
        $hunt = HuntFactory::createOne([
            'participant' => $this->getDesigner($I),
            'team' => $team,
            'location' => $location,
            'huntStatus' => huntStatusEnum::HUNT_DRAFT,
            'huntTitle' => 'Chasse à modifier',
        ]);

        $I->amOnPage('/hunt/'.$hunt->getId().'/edit');
        $I->fillField('hunt_form[huntTitle]', 'Titre modifié');
        $I->click('Enregistrer la chasse');
        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('Titre modifié');
    }

    /**
     * @throws \Throwable
     */
    public function testDesignerCanPublishAndArchiveHunt(ApplicationTester $I): void
    {
        $team = TeamFactory::createOne();
        $location = LocationFactory::createOne();
        $hunt = HuntFactory::createOne([
            'participant' => $this->getDesigner($I),
            'team' => $team,
            'location' => $location,
            'huntStatus' => huntStatusEnum::HUNT_DRAFT,
            'huntTitle' => 'Chasse de test',
        ]);

        $I->amOnPage('/hunt');
        $I->click('button[aria-label="Publier la chasse"]');
        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('Chasse de test');

        $I->amOnPage('/hunt');
        $I->click('button[aria-label="Archiver la chasse"]');
        $I->amOnPage('/hunt/archived');
        $I->see('Chasse de test');
    }

    /**
     * @throws \Throwable
     */
    public function testPublishedHuntCannotBeEdited(ApplicationTester $I): void
    {
        $team = TeamFactory::createOne();
        $location = LocationFactory::createOne();
        $hunt = HuntFactory::createOne([
            'participant' => $this->getDesigner($I),
            'team' => $team,
            'location' => $location,
            'huntStatus' => huntStatusEnum::HUNT_PUBLISHED,
            'huntTitle' => 'Chasse publiée',
        ]);

        $I->amOnPage('/hunt/'.$hunt->getId().'/edit');
        $I->see('Cette chasse est publiée');
    }

    /**
     * @throws \Throwable
     */
    public function testDesignerCanDeleteDraftHunt(ApplicationTester $I): void
    {
        $team = TeamFactory::createOne();
        $location = LocationFactory::createOne();
        $hunt = HuntFactory::createOne([
            'participant' => $this->getDesigner($I),
            'team' => $team,
            'location' => $location,
            'huntStatus' => huntStatusEnum::HUNT_DRAFT,
            'huntTitle' => 'Chasse à supprimer',
        ]);

        $I->amOnPage('/hunt');
        $huntId = $hunt->getId();
        $I->click('form[action="/hunt/'.$huntId.'/delete"] button[aria-label="Supprimer la chasse"]');
        $I->dontSeeInRepository(Hunt::class, ['id' => $huntId]);
    }

    /**
     * @throws \Throwable
     */
    private function createPublishedHuntWithRun(ApplicationTester $I, string $runStatus): Hunt
    {
        $hunt = HuntFactory::createOne([
            'participant' => $this->getDesigner($I),
            'team' => TeamFactory::createOne(),
            'location' => LocationFactory::createOne(),
            'huntStatus' => huntStatusEnum::HUNT_PUBLISHED,
            'huntTitle' => 'Chasse en cours de jeu',
        ]);
        RunFactory::createOne([
            'hunt' => $hunt,
            'player' => $this->getDesigner($I),
            'runStatus' => $runStatus,
            'runEndedAt' => Run::STATUS_ONGOING === $runStatus ? null : new \DateTimeImmutable(),
            'finalScore' => null,
        ]);

        return $hunt;
    }

    /**
     * @throws \Throwable
     */
    public function testHuntWithOngoingRunCannotBeUnpublished(ApplicationTester $I): void
    {
        $hunt = $this->createPublishedHuntWithRun($I, Run::STATUS_ONGOING);

        $I->amOnPage('/hunt');
        $I->click('button[aria-label="Dépublier la chasse"]');
        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('Des joueurs ont une partie en cours sur cette chasse, elle ne peut pas être dépubliée.');
        $I->seeInRepository(Hunt::class, ['id' => $hunt->getId(), 'huntStatus' => huntStatusEnum::HUNT_PUBLISHED]);
    }

    /**
     * @throws \Throwable
     */
    public function testHuntWithOnlyFinishedRunsCanBeUnpublished(ApplicationTester $I): void
    {
        $hunt = $this->createPublishedHuntWithRun($I, Run::STATUS_COMPLETED);

        $I->amOnPage('/hunt');
        $I->click('button[aria-label="Dépublier la chasse"]');
        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('La chasse a été dépubliée et peut être modifiée.');
        $I->seeInRepository(Hunt::class, ['id' => $hunt->getId(), 'huntStatus' => huntStatusEnum::HUNT_DRAFT]);
    }

    /**
     * @throws \Throwable
     */
    public function testHuntWithOngoingRunCannotBeArchived(ApplicationTester $I): void
    {
        $hunt = $this->createPublishedHuntWithRun($I, Run::STATUS_ONGOING);

        $I->amOnPage('/hunt');
        $I->click('button[aria-label="Archiver la chasse"]');
        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('Des joueurs ont une partie en cours sur cette chasse, elle ne peut pas être archivée.');
        $I->seeInRepository(Hunt::class, ['id' => $hunt->getId(), 'huntStatus' => huntStatusEnum::HUNT_PUBLISHED]);
    }

    /**
     * @throws \Throwable
     */
    public function testHuntWithOngoingRunCannotBeDeleted(ApplicationTester $I): void
    {
        $hunt = $this->createPublishedHuntWithRun($I, Run::STATUS_ONGOING);
        $huntId = $hunt->getId();

        $I->amOnPage('/hunt');
        $I->click('form[action="/hunt/'.$huntId.'/delete"] button[aria-label="Supprimer la chasse"]');
        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('Des joueurs ont une partie en cours sur cette chasse, elle ne peut pas être supprimée.');
        $I->seeInRepository(Hunt::class, ['id' => $huntId]);
    }

    /**
     * @throws \Throwable
     */
    private function createHuntAs(ApplicationTester $I, rolesEnum $role, string $email): User
    {
        $entityManager = $I->grabService(ManagerRegistry::class)->getManager();
        $user = new User();
        $user->setUserEmail($email);
        $user->setUserNickname(strstr($email, '@', true));
        $user->setRoles([$role->value]);
        $user->setPassword($I->grabService(UserPasswordHasherInterface::class)->hashPassword($user, 'password'));
        $entityManager->persist($user);
        $entityManager->flush();

        // Replace the designer session opened in _before()
        $I->amOnPage('/logout');
        $I->amOnPage('/login');
        $I->submitForm('form', [
            '_username' => $email,
            '_password' => 'password',
            '_csrf_token' => $I->grabValueFrom('input[name="_csrf_token"]'),
        ]);
        $I->dontSeeInCurrentUrl('/login');

        $I->amOnPage('/hunt/create');
        $I->submitForm('form', [
            'hunt_form[huntTitle]' => 'Chasse de '.$role->value,
            'hunt_form[huntEstimatedMinutes]' => '60',
            'hunt_form[difficultyLevel]' => 'DIFFICULTY_EASY',
        ]);
        $I->seeInRepository(Hunt::class, ['huntTitle' => 'Chasse de '.$role->value, 'participant' => $user]);

        return $user;
    }

    /**
     * @throws \Throwable
     */
    public function testPlayerBecomesDesignerWhenCreatingHunt(ApplicationTester $I): void
    {
        $this->createHuntAs($I, rolesEnum::ROLE_PLAYER, 'player@example.com');

        // Still logged in after the role change
        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('Chasse de ROLE_PLAYER');
        $I->seeInRepository(User::class, ['userEmail' => 'player@example.com', 'roles' => rolesEnum::ROLE_DESIGNER]);
    }

    /**
     * @throws \Throwable
     */
    public function testAdminKeepsAdminRoleWhenCreatingHunt(ApplicationTester $I): void
    {
        $this->createHuntAs($I, rolesEnum::ROLE_ADMIN, 'admin@example.com');

        $I->seeInRepository(User::class, ['userEmail' => 'admin@example.com', 'roles' => rolesEnum::ROLE_ADMIN]);
    }
}
