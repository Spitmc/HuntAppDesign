<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Entity\Hunt;
use App\Entity\Run;
use App\Entity\User;
use App\Service\ClanScore;
use Codeception\Test\Unit;

final class ClanScoreTest extends Unit
{
    public function testHuntScoreNeedsAtLeastTwoPlayers(): void
    {
        $this->assertNull(ClanScore::forHunt([]));
        $this->assertNull(ClanScore::forHunt([100]));
    }

    public function testHuntScoreIsTheRoundedAverageOfPlayers(): void
    {
        $this->assertSame(75, ClanScore::forHunt([100, 50]));
        $this->assertSame(76, ClanScore::forHunt([100, 51]));
    }

    public function testTotalSumsRankedHuntsWithBestRunOfEachPlayer(): void
    {
        [$alice, $bob, $carol] = [$this->user(1), $this->user(2), $this->user(3)];
        [$firstHunt, $secondHunt] = [$this->hunt(1), $this->hunt(2)];

        $runs = [
            // First hunt: best of Alice is 100, Bob has 50 => average 75.
            $this->teamRun($alice, $firstHunt, 40),
            $this->teamRun($alice, $firstHunt, 100),
            $this->teamRun($bob, $firstHunt, 50),
            // Second hunt: only Alice completed it => not ranked.
            $this->teamRun($alice, $secondHunt, 80),
            $this->teamRun($bob, $secondHunt, null, Run::STATUS_ONGOING),
            $this->teamRun($carol, $secondHunt, 0, Run::STATUS_ABANDONED),
        ];

        $this->assertSame(75, ClanScore::total($runs));

        // A second player completes the second hunt => average 50 is added.
        $runs[] = $this->teamRun($carol, $secondHunt, 20);

        $this->assertSame(125, ClanScore::total($runs));
    }

    public function testMemberScoreSumsTheirBestScoreOnEachHunt(): void
    {
        [$alice, $bob] = [$this->user(1), $this->user(2)];
        [$firstHunt, $secondHunt] = [$this->hunt(1), $this->hunt(2)];

        $runs = [
            $this->teamRun($alice, $firstHunt, 40),
            $this->teamRun($alice, $firstHunt, 100),
            $this->teamRun($alice, $secondHunt, 80),
            $this->teamRun($bob, $firstHunt, 50),
        ];

        $this->assertSame(180, ClanScore::forMember($runs, $alice));
        $this->assertSame(50, ClanScore::forMember($runs, $bob));
        $this->assertSame(0, ClanScore::forMember($runs, $this->user(3)));
    }

    private function teamRun(User $player, Hunt $hunt, ?int $score, string $status = Run::STATUS_COMPLETED): Run
    {
        return (new Run())->setPlayer($player)->setHunt($hunt)->setRunStatus($status)->setFinalScore($score);
    }

    private function user(int $id): User
    {
        $user = new User();
        (new \ReflectionProperty(User::class, 'id'))->setValue($user, $id);

        return $user;
    }

    private function hunt(int $id): Hunt
    {
        $hunt = new Hunt();
        (new \ReflectionProperty(Hunt::class, 'id'))->setValue($hunt, $id);

        return $hunt;
    }
}
