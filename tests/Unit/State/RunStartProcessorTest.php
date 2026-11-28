<?php

declare(strict_types=1);

namespace App\Tests\Unit\State;

use ApiPlatform\Metadata\Post;
use App\Entity\Clan;
use App\Entity\Hunt;
use App\Entity\IncludeTo;
use App\Entity\JoinClan;
use App\Entity\Riddle;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use App\Repository\HuntRepository;
use App\Repository\IncludeToRepository;
use App\Repository\JoinClanRepository;
use App\Repository\RunRepository;
use App\State\RunStartProcessor;
use Codeception\Test\Unit;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class RunStartProcessorTest extends Unit
{
    public function testRunIsSoloByDefaultEvenForClanMember(): void
    {
        $run = $this->processor(new Clan())->process(null, new Post(), ['huntId' => 1], ['request' => Request::create('/api/hunts/1/runs', 'POST')]);

        $this->assertNull($run->getClan());
        $this->assertFalse($run->isTeamRun());
    }

    public function testSoloModeDoesNotLinkTheClan(): void
    {
        $run = $this->processor(new Clan())->process(null, new Post(), ['huntId' => 1], ['request' => Request::create('/api/hunts/1/runs?mode=solo', 'POST')]);

        $this->assertNull($run->getClan());
    }

    public function testTeamModeLinksTheRunToThePlayerClan(): void
    {
        $clan = new Clan();

        $run = $this->processor($clan)->process(null, new Post(), ['huntId' => 1], ['request' => Request::create('/api/hunts/1/runs?mode=team', 'POST')]);

        $this->assertSame($clan, $run->getClan());
        $this->assertTrue($run->isTeamRun());
    }

    public function testTeamModeWithoutClanIsRejected(): void
    {
        $this->expectException(UnprocessableEntityHttpException::class);

        $this->processor(null)->process(null, new Post(), ['huntId' => 1], ['request' => Request::create('/api/hunts/1/runs?mode=team', 'POST')]);
    }

    private function processor(?Clan $clan): RunStartProcessor
    {
        $user = new User();
        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn($user);

        $hunt = (new Hunt())->setHuntStatus(huntStatusEnum::HUNT_PUBLISHED);
        $huntRepository = $this->createStub(HuntRepository::class);
        $huntRepository->method('find')->willReturn($hunt);

        $runRepository = $this->createStub(RunRepository::class);
        $runRepository->method('findOneBy')->willReturn(null);

        $includeToRepository = $this->createStub(IncludeToRepository::class);
        $includeToRepository->method('findOneBy')->willReturn((new IncludeTo())->setHunt($hunt)->setRiddle(new Riddle()));

        $joinClanRepository = $this->createStub(JoinClanRepository::class);
        $joinClanRepository->method('findOneBy')->willReturn(
            null === $clan ? null : (new JoinClan())->setUserRelation($user)->setClan($clan)
        );

        return new RunStartProcessor(
            $security,
            $huntRepository,
            $runRepository,
            $includeToRepository,
            $joinClanRepository,
            $this->createStub(EntityManagerInterface::class),
        );
    }
}
