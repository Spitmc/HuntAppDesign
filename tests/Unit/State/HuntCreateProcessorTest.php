<?php

declare(strict_types=1);

namespace App\Tests\Unit\State;

use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Hunt;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use App\State\HuntCreateProcessor;
use Codeception\Test\Unit;
use Symfony\Bundle\SecurityBundle\Security;

final class HuntCreateProcessorTest extends Unit
{
    public function testCreatedHuntBelongsToConnectedUserAsDraft(): void
    {
        $user = new User();
        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn($user);

        $hunt = new Hunt();
        $persistProcessor = $this->createMock(ProcessorInterface::class);
        $persistProcessor->expects($this->once())->method('process')->with($hunt)->willReturn($hunt);

        (new HuntCreateProcessor($persistProcessor, $security))->process($hunt, new Post());

        $this->assertSame($user, $hunt->getParticipant());
        $this->assertSame(huntStatusEnum::HUNT_DRAFT, $hunt->getHuntStatus());
        $this->assertNotNull($hunt->getHuntCreatedAt());
        $this->assertTrue($hunt->isManagedBy($user));
    }
}
