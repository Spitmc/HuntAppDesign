<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\BelongTo;
use App\Entity\Hunt;
use App\Entity\Team;
use App\Entity\User;
use Codeception\Test\Unit;

final class HuntTest extends Unit
{
    public function testAnonymousUserDoesNotManageHunt(): void
    {
        $this->assertFalse((new Hunt())->setParticipant(new User())->isManagedBy(null));
    }

    public function testCreatorManagesHunt(): void
    {
        $creator = new User();

        $this->assertTrue((new Hunt())->setParticipant($creator)->isManagedBy($creator));
    }

    public function testTeamMemberManagesHunt(): void
    {
        $member = new User();
        $team = (new Team())->addBelongTo((new BelongTo())->setUserRelation($member));
        $hunt = (new Hunt())->setParticipant(new User())->setTeam($team);

        $this->assertTrue($hunt->isManagedBy($member));
    }

    public function testOtherUserDoesNotManageHunt(): void
    {
        $team = (new Team())->addBelongTo((new BelongTo())->setUserRelation(new User()));
        $hunt = (new Hunt())->setParticipant(new User())->setTeam($team);

        $this->assertFalse($hunt->isManagedBy(new User()));
    }
}
