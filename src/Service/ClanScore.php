<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Run;
use App\Entity\User;

/**
 * Clan scoring rules from the analysis file:
 *  - score of a clan on a hunt = average of the best score of each member who completed it in team mode,
 *    with at least MIN_PLAYERS players, otherwise the clan is not ranked on this hunt (0 in the general ranking);
 *  - general score of a clan = sum of its scores on each hunt.
 *
 * Only team runs are linked to a clan, so solo runs never count here.
 */
final class ClanScore
{
    public const int MIN_PLAYERS = 2;

    /**
     * Score of a clan on one hunt, or null when not enough players completed it.
     *
     * @param list<int> $playerScores best score of each player on the hunt
     */
    public static function forHunt(array $playerScores): ?int
    {
        if (\count($playerScores) < self::MIN_PLAYERS) {
            return null;
        }

        return (int) round(array_sum($playerScores) / \count($playerScores));
    }

    /**
     * General score of a clan: sum of its ranked hunt scores.
     *
     * @param iterable<Run> $runs team runs of the clan
     */
    public static function total(iterable $runs): int
    {
        $total = 0;
        foreach (self::bestScores($runs) as $playerScores) {
            $total += self::forHunt(array_values($playerScores)) ?? 0;
        }

        return $total;
    }

    /**
     * Contribution of a member: sum of their best team score on each hunt.
     *
     * @param iterable<Run> $runs team runs of the clan
     */
    public static function forMember(iterable $runs, User $member): int
    {
        $total = 0;
        foreach (self::bestScores($runs) as $playerScores) {
            $total += $playerScores[$member->getId()] ?? 0;
        }

        return $total;
    }

    /**
     * Best score of each player on each hunt, from completed runs only.
     *
     * @param iterable<Run> $runs
     *
     * @return array<int, array<int, int>> hunt id => player id => best score
     */
    private static function bestScores(iterable $runs): array
    {
        $best = [];
        foreach ($runs as $run) {
            $huntId = $run->getHunt()?->getId();
            $playerId = $run->getPlayer()?->getId();
            $score = $run->getFinalScore();
            if (Run::STATUS_COMPLETED !== $run->getRunStatus() || null === $huntId || null === $playerId || null === $score) {
                continue;
            }
            $best[$huntId][$playerId] = max($score, $best[$huntId][$playerId] ?? 0);
        }

        return $best;
    }
}
