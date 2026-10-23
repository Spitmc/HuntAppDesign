<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Entity\User;
use App\Enum\huntStatusEnum;
use App\Factory\HuntFactory;
use App\Factory\LocationFactory;
use App\Factory\TeamFactory;
use App\Factory\UserFactory;
use App\Tests\Support\ApplicationTester;

final class HuntRiddlesCest
{
    private ?User $designer = null;

    /**
     * @throws \Throwable
     */
    private function getDesigner(): User
    {
        if (null !== $this->designer) {
            return $this->designer;
        }

        $designer = UserFactory::new()->create([
            'userEmail' => 'designer@example.com',
            'userNickname' => 'designer_test',
            'roles' => ['ROLE_DESIGNER'],
            'password' => 'password',
        ]);

        $this->designer = $designer;

        return $this->designer;
    }

    /**
     * @throws \Throwable
     */
    private function loginDesigner(ApplicationTester $I): void
    {
        $this->getDesigner();

        $I->amOnPage('/login');
        $I->submitForm('form', [
            '_username' => 'designer@example.com',
            '_password' => 'password',
            '_csrf_token' => $I->grabValueFrom('input[name="_csrf_token"]'),
        ]);
        $I->seeInCurrentUrl('/');
    }

    /**
     * @throws \Throwable
     */
    public function _before(ApplicationTester $I): void
    {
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
            'participant' => $this->getDesigner(),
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
        $I->fillField('hunt[huntTitle]', 'Chasse de test');
        $I->fillField('hunt[huntDescription]', 'Description de test');
        $I->fillField('hunt[huntEstimatedMinutes]', '60');
        $I->selectOption('hunt[difficultyLevel]', 'EASY');
        $I->submitForm('form', [
            'hunt[huntTitle]' => 'Chasse de test',
            'hunt[huntDescription]' => 'Description de test',
            'hunt[huntEstimatedMinutes]' => '60',
            'hunt[difficultyLevel]' => 'EASY',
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
        $I->fillField('hunt[huntTitle]', 'Chasse avec énigme');
        $I->fillField('hunt[huntEstimatedMinutes]', '60');
        $I->selectOption('hunt[difficultyLevel]', 'EASY');
        $I->submitForm('form', [
            'hunt[huntTitle]' => 'Chasse avec énigme',
            'hunt[huntEstimatedMinutes]' => '60',
            'hunt[difficultyLevel]' => 'EASY',
            'hunt[riddles][0][riddleType]' => 'text',
            'hunt[riddles][0][riddleTitle]' => 'Énigme texte',
            'hunt[riddles][0][riddleStatement]' => 'Quel est le bon mot ?',
            'hunt[riddles][0][expectedAnswer]' => 'secret',
            'hunt[riddles][0][riddlePoints]' => '10',
            'hunt[riddles][0][riddleEstimatedMinutes]' => '5',
        ]);

        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('Chasse avec énigme');
    }

    /**
     * @throws \Throwable
     */
    public function testDesignerCanSubmitMultipleRiddleTypes(ApplicationTester $I): void
    {
        $I->amOnPage('/hunt/create');
        $I->fillField('hunt[huntTitle]', 'Chasse multi-énigmes');
        $I->fillField('hunt[huntDescription]', 'Test de création de plusieurs énigmes');
        $I->fillField('hunt[huntEstimatedMinutes]', '60');
        $I->selectOption('hunt[difficultyLevel]', 'EASY');
        $I->submitForm('form', [
            'hunt[huntTitle]' => 'Chasse multi-énigmes',
            'hunt[huntDescription]' => 'Test de création de plusieurs énigmes',
            'hunt[huntEstimatedMinutes]' => '60',
            'hunt[difficultyLevel]' => 'EASY',
            'hunt[riddles][0][riddleType]' => 'text',
            'hunt[riddles][0][riddleTitle]' => 'Énigme texte',
            'hunt[riddles][0][riddleStatement]' => 'Quel est le mot secret ?',
            'hunt[riddles][0][expectedAnswer]' => 'secret',
            'hunt[riddles][0][riddlePoints]' => '10',
            'hunt[riddles][0][riddleEstimatedMinutes]' => '5',
            'hunt[riddles][1][riddleType]' => 'qcm',
            'hunt[riddles][1][riddleTitle]' => 'Énigme QCM',
            'hunt[riddles][1][riddleStatement]' => 'Quelle couleur ?',
            'hunt[riddles][1][riddlePoints]' => '15',
            'hunt[riddles][1][riddleEstimatedMinutes]' => '7',
            'hunt[riddles][1][choices][0][choiceLabel]' => 'Rouge',
            'hunt[riddles][1][choices][1][choiceLabel]' => 'Bleu',
            'hunt[riddles][1][choices][2][choiceLabel]' => 'Vert',
            'hunt[riddles][2][riddleType]' => 'gps',
            'hunt[riddles][2][riddleTitle]' => 'Énigme GPS',
            'hunt[riddles][2][riddleStatement]' => 'Où est le point de départ ?',
            'hunt[riddles][2][riddlePoints]' => '20',
            'hunt[riddles][2][riddleEstimatedMinutes]' => '10',
        ]);

        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->see('Chasse multi-énigmes');
    }

    /**
     * @throws \Throwable
     */
    public function testDesignerCanEditDraftHunt(ApplicationTester $I): void
    {
        $team = TeamFactory::createOne();
        $location = LocationFactory::createOne();
        $hunt = HuntFactory::createOne([
            'participant' => $this->getDesigner(),
            'team' => $team,
            'location' => $location,
            'huntStatus' => huntStatusEnum::HUNT_DRAFT,
            'huntTitle' => 'Chasse à modifier',
        ]);

        $I->amOnPage('/hunt/'.$hunt->getId().'/edit');
        $I->fillField('hunt[huntTitle]', 'Titre modifié');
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
            'participant' => $this->getDesigner(),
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
            'participant' => $this->getDesigner(),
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
            'participant' => $this->getDesigner(),
            'team' => $team,
            'location' => $location,
            'huntStatus' => huntStatusEnum::HUNT_DRAFT,
            'huntTitle' => 'Chasse à supprimer',
        ]);

        $I->amOnPage('/hunt');
        $I->click('form[action="/hunt/'.$hunt->getId().'/delete"] button[aria-label="Supprimer la chasse"]');
        $I->seeCurrentUrlMatches('#/hunt$#');
        $I->dontSee('Chasse à supprimer');
    }
}
