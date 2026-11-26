<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\BelongTo;
use App\Entity\Team;
use App\Entity\User;
use Codeception\Test\Unit;

final class TeamTest extends Unit
{
    public function testAnonymousUserIsNotMember(): void
    {
        $this->assertFalse((new Team())->hasMember(null));
    }

    public function testUserWithMembershipIsMember(): void
    {
        $member = new User();
        $belongTo = (new BelongTo())->setUserRelation($member);
        $team = (new Team())->addBelongTo($belongTo);

        $this->assertTrue($team->hasMember($member));
        $this->assertSame($belongTo, $team->findBelongTo($member));
    }

    public function testOtherUserIsNotMember(): void
    {
        $team = (new Team())->addBelongTo((new BelongTo())->setUserRelation(new User()));

        $this->assertFalse($team->hasMember(new User()));
        $this->assertNull($team->findBelongTo(new User()));
    }
}
