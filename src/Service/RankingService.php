<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Hunt;
use App\Entity\User;
use App\Repository\JoinClanRepository;
use App\Repository\RunRepository;

/**
 * Builds the player and clan rankings.
 *
 * Only the best completed run of a player on each hunt counts: playing a hunt again
 * can improve a score but never adds up. Clan scores follow the rules of ClanScore.
 */
final readonly class RankingService
{
    public const int RANKING_SIZE = 10;
    public const int HUNT_CLAN_RANKING_SIZE = 3;

    public function __construct(
        private RunRepository $runRepository,
        private JoinClanRepository $joinClanRepository,
    ) {
    }

    /**
     * @return array{
     *     ranking: list<array{position: int, userId: int, nickname: string, score: int, completedHunts: int}>,
     *     me: array{position: int, userId: int, nickname: string, score: int, completedHunts: int},
     * }
     */
    public function playerRanking(User $user, ?Hunt $hunt = null): array
    {
        $ranking = [];
        foreach ($this->rankPlayers($this->runRepository->findBestPlayerScores($hunt)) as $entry) {
            $ranking[] = [
                'position' => $entry['position'],
                'userId' => $entry['id'],
                'nickname' => $entry['name'],
                'score' => $entry['score'],
                'completedHunts' => $entry['runCount'],
            ];
        }

        $me = [
            'position' => \count($ranking) + 1,
            'userId' => (int) $user->getId(),
            'nickname' => (string) $user->getUserNickname(),
            'score' => 0,
            'completedHunts' => 0,
        ];
        foreach ($ranking as $entry) {
            if ($entry['userId'] === $user->getId()) {
                $me = $entry;
            }
        }

        return ['ranking' => \array_slice($ranking, 0, self::RANKING_SIZE), 'me' => $me];
    }

    /**
     * Clans without any ranked hunt are left out of the ranking.
     *
     * @return array{
     *     ranking: list<array{position: int, clanId: int, name: string, score: int}>,
     *     myClan: array{position: int, clanId: int, name: string, score: int}|null,
     * }
     */
    public function clanRanking(User $user, ?Hunt $hunt = null): array
    {
        $ranking = [];
        foreach ($this->rankClans($this->runRepository->findBestClanScores($hunt)) as $entry) {
            $ranking[] = [
                'position' => $entry['position'],
                'clanId' => $entry['id'],
                'name' => $entry['name'],
                'score' => $entry['score'],
            ];
        }

        $myClan = null;
        $clan = $this->joinClanRepository->findOneBy(['userRelation' => $user])?->getClan();
        if (null !== $clan) {
            $myClan = [
                'position' => \count($ranking) + 1,
                'clanId' => (int) $clan->getId(),
                'name' => (string) $clan->getClanName(),
                'score' => 0,
            ];
            foreach ($ranking as $entry) {
                if ($entry['clanId'] === $clan->getId()) {
                    $myClan = $entry;
                }
            }
        }

        return ['ranking' => \array_slice($ranking, 0, self::RANKING_SIZE), 'myClan' => $myClan];
    }

    /**
     * Rankings of the players and the clans on one hunt.
     * The user and their clan are null when they are not ranked on the hunt.
     *
     * @return array{
     *     players: list<array{position: int, name: string, score: int}>,
     *     myPlayer: array{position: int, name: string, score: int}|null,
     *     clans: list<array{position: int, name: string, score: int, players: int}>,
     *     myClan: array{position: int, name: string, score: int, players: int}|null,
     *     minClanPlayers: int,
     * }
     */
    public function huntRanking(User $user, Hunt $hunt): array
    {
        $players = [];
        $myPlayer = null;
        foreach ($this->rankPlayers($this->runRepository->findBestPlayerScores($hunt)) as $player) {
            $entry = ['position' => $player['position'], 'name' => $player['name'], 'score' => $player['score']];
            $players[] = $entry;
            if ($player['id'] === $user->getId()) {
                $myPlayer = $entry;
            }
        }

        $clans = [];
        $myClan = null;
        $myClanId = $this->joinClanRepository->findClanIdByUser($user);
        foreach ($this->rankClans($this->runRepository->findBestClanScores($hunt)) as $clan) {
            $entry = [
                'position' => $clan['position'],
                'name' => $clan['name'],
                'score' => $clan['score'],
                'players' => $clan['runCount'],
            ];
            $clans[] = $entry;
            if ($clan['id'] === $myClanId) {
                $myClan = $entry;
            }
        }

        return [
            'players' => \array_slice($players, 0, self::RANKING_SIZE),
            'myPlayer' => $myPlayer,
            'clans' => \array_slice($clans, 0, self::HUNT_CLAN_RANKING_SIZE),
            'myClan' => $myClan,
            'minClanPlayers' => ClanScore::MIN_PLAYERS,
        ];
    }

    /**
     * Adds up the best scores of each player.
     *
     * @param list<array{id: int|string, name: string, score: int|string|null}> $rows
     *
     * @return list<array{position: int, id: int, name: string, score: int, runCount: int}>
     */
    private function rankPlayers(array $rows): array
    {
        $totals = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $totals[$id] ??= ['id' => $id, 'name' => $row['name'], 'score' => 0, 'runCount' => 0];
            $totals[$id]['score'] += (int) $row['score'];
            ++$totals[$id]['runCount'];
        }

        return $this->sortByScore($totals);
    }

    /**
     * Adds up the scores of each clan on the hunts where it has enough players.
     *
     * @param list<array{id: int|string, name: string, huntId: int|string, score: int|string}> $rows
     *
     * @return list<array{position: int, id: int, name: string, score: int, runCount: int}>
     */
    private function rankClans(array $rows): array
    {
        $names = [];
        $scores = [];
        foreach ($rows as $row) {
            $names[(int) $row['id']] = $row['name'];
            $scores[(int) $row['id']][(int) $row['huntId']][] = (int) $row['score'];
        }

        $totals = [];
        foreach ($scores as $id => $hunts) {
            foreach ($hunts as $playerScores) {
                $huntScore = ClanScore::forHunt($playerScores);
                if (null === $huntScore) {
                    continue;
                }
                $totals[$id] ??= ['id' => $id, 'name' => $names[$id], 'score' => 0, 'runCount' => 0];
                $totals[$id]['score'] += $huntScore;
                $totals[$id]['runCount'] += \count($playerScores);
            }
        }

        return $this->sortByScore($totals);
    }

    /**
     * Sorts by score, and by name for ties, then adds the positions.
     *
     * @param array<int, array{id: int, name: string, score: int, runCount: int}> $totals
     *
     * @return list<array{position: int, id: int, name: string, score: int, runCount: int}>
     */
    private function sortByScore(array $totals): array
    {
        usort(
            $totals,
            static fn (array $a, array $b): int => [$b['score'], $a['name']] <=> [$a['score'], $b['name']],
        );

        $ranking = [];
        foreach ($totals as $index => $total) {
            $ranking[] = ['position' => $index + 1] + $total;
        }

        return $ranking;
    }
}
