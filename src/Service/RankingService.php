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
 * can improve a score but never adds up. A clan scores the runs played on its behalf.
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
        foreach ($this->rank($this->runRepository->findBestPlayerScores($hunt)) as $entry) {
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
     * @return array{
     *     ranking: list<array{position: int, clanId: int, name: string, score: int}>,
     *     myClan: array{position: int, clanId: int, name: string, score: int}|null,
     * }
     */
    public function clanRanking(User $user, ?Hunt $hunt = null): array
    {
        $ranking = [];
        foreach ($this->rank($this->runRepository->findBestClanScores($hunt)) as $entry) {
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
     * The user and their clan are null when they have not completed the hunt.
     *
     * @return array{
     *     players: list<array{position: int, name: string, score: int}>,
     *     myPlayer: array{position: int, name: string, score: int}|null,
     *     clans: list<array{position: int, name: string, score: int}>,
     *     myClan: array{position: int, name: string, score: int}|null,
     * }
     */
    public function huntRanking(User $user, Hunt $hunt): array
    {
        $players = $this->rank($this->runRepository->findBestPlayerScores($hunt));
        $clans = $this->rank($this->runRepository->findBestClanScores($hunt));
        $myClanId = $this->joinClanRepository->findClanIdByUser($user);

        return [
            'players' => $this->toHuntEntries(\array_slice($players, 0, self::RANKING_SIZE)),
            'myPlayer' => $this->toHuntEntries($this->filterById($players, (int) $user->getId()))[0] ?? null,
            'clans' => $this->toHuntEntries(\array_slice($clans, 0, self::HUNT_CLAN_RANKING_SIZE)),
            'myClan' => null !== $myClanId ? $this->toHuntEntries($this->filterById($clans, $myClanId))[0] ?? null : null,
        ];
    }

    /**
     * @param list<array{position: int, id: int, name: string, score: int, runCount: int}> $ranking
     *
     * @return list<array{position: int, id: int, name: string, score: int, runCount: int}>
     */
    private function filterById(array $ranking, int $id): array
    {
        return array_values(array_filter($ranking, static fn (array $entry): bool => $entry['id'] === $id));
    }

    /**
     * @param list<array{position: int, id: int, name: string, score: int, runCount: int}> $ranking
     *
     * @return list<array{position: int, name: string, score: int}>
     */
    private function toHuntEntries(array $ranking): array
    {
        return array_map(
            static fn (array $entry): array => ['position' => $entry['position'], 'name' => $entry['name'], 'score' => $entry['score']],
            $ranking,
        );
    }

    /**
     * Adds up the best scores of each competitor, then sorts them by score, and by name for ties.
     *
     * @param list<array{id: int|string, name: string, score: int|string|null}> $rows
     *
     * @return list<array{position: int, id: int, name: string, score: int, runCount: int}>
     */
    private function rank(array $rows): array
    {
        $totals = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $totals[$id] ??= ['id' => $id, 'name' => $row['name'], 'score' => 0, 'runCount' => 0];
            $totals[$id]['score'] += (int) $row['score'];
            ++$totals[$id]['runCount'];
        }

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
