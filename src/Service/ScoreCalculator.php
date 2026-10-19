<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Run;

class ScoreCalculator
{
    /**
     * Calculate score for each player.
     */
    public function calculateSoloScore(Run $run): int
    {
        $totalScore = 0;
        foreach ($run->getSteps() as $step) {
            $riddle = $step->getRiddle();
            if (!$riddle || !$step->getArrivedAt() || !$step->getSolvedAt()) {
                continue;
            }
            $maxPoints = $riddle->getRiddlePoints();
            $recommendedTimeInSeconds = $riddle->getRiddleEstimatedMinutes() * 60;
            $actualTimeInSeconds = $step->getSolvedAt()->getTimestamp() - $step->getArrivedAt()->getTimestamp();
            $stepScore = $maxPoints;
            if ($actualTimeInSeconds > $recommendedTimeInSeconds) {
                $extraTime = $actualTimeInSeconds - $recommendedTimeInSeconds;
                $timePenalty = (int) ($extraTime / 10); // Ex: -1 point toutes les 10 secondes de retard
                $stepScore -= $timePenalty;
            }
            $totalScore += max($stepScore, 0);
        }

        return $totalScore;
    }

    /**
     * Put the team score on 20.
     *
     * @param int[] $soloScores
     */
    public function calculateTeamScore(array $soloScores, int $maxPossibleScorePerPlayer): float
    {
        $numberOfPlayers = count($soloScores);
        if (0 === $numberOfPlayers || 0 === $maxPossibleScorePerPlayer) {
            return 0.0;
        }
        $totalTeamScore = array_sum($soloScores);
        $theoreticalMaxScore = $numberOfPlayers * $maxPossibleScorePerPlayer;
        $scoreOutOftwenty = ($totalTeamScore / $theoreticalMaxScore) * 20;

        return round($scoreOutOftwenty, 2);
    }
}
