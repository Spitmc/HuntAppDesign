<?php

namespace App\Controller;

use App\Entity\Hunt;
use App\Entity\Run;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use App\Repository\JoinClanRepository;
use App\Repository\RunRepository;
use App\Service\ClanScore;
use App\Service\RankingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class ScoreController extends AbstractController
{
    private const int RANKING_SIZE = 10;
    private const int CLAN_RANKING_SIZE = 3;

    #[Route('/api/me/score', name: 'api_me_score', methods: ['GET'])]
    public function score(#[CurrentUser] User $user, EntityManagerInterface $em, RankingService $rankingService): JsonResponse
    {
        $playerRanking = $rankingService->playerRanking($user);

        $runs = $em->getRepository(Run::class)->findBy(['player' => $user, 'runStatus' => Run::STATUS_COMPLETED]);

        $playSeconds = 0;
        $malusSeconds = 0;
        $attempts = 0;
        $solved = 0;

        foreach ($runs as $run) {
            if (null !== $run->getRunStartedAt() && null !== $run->getRunEndedAt()) {
                $playSeconds += $run->getRunEndedAt()->getTimestamp() - $run->getRunStartedAt()->getTimestamp();
            }
            foreach ($run->getSteps() as $step) {
                $attempts += (int) $step->getAttemptCount();
                if (null !== $step->getSolvedAt()) {
                    ++$solved;
                }
                $estimated = $step->getRiddle()?->getRiddleEstimatedMinutes();
                if (null !== $estimated && null !== $step->getArrivedAt() && null !== $step->getSolvedAt()) {
                    $spent = $step->getSolvedAt()->getTimestamp() - $step->getArrivedAt()->getTimestamp();
                    $malusSeconds += max(0, $spent - $estimated * 60);
                }
            }
        }

        return $this->json([
            'me' => $playerRanking['me'],
            'ranking' => $playerRanking['ranking'],
            'stats' => [
                'playMinutes' => intdiv($playSeconds, 60),
                'malusMinutes' => intdiv($malusSeconds, 60),
                'huntCount' => \count($runs),
                'precision' => $attempts > 0 ? (int) round($solved / $attempts * 100) : null,
            ],
        ]);
    }

    #[Route('/api/hunts/{id}/score', name: 'api_hunt_score', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function huntScore(
        Hunt $hunt,
        #[CurrentUser] User $user,
        RunRepository $runRepository,
        JoinClanRepository $joinClanRepository,
    ): JsonResponse {
        if (huntStatusEnum::HUNT_PUBLISHED !== $hunt->getHuntStatus()) {
            throw $this->createNotFoundException('Cette chasse n\'est pas disponible.');
        }
        $playerRows = $runRepository->findPlayerRankingByHunt($hunt);
        $players = [];
        $myPlayer = null;
        foreach ($playerRows as $index => $row) {
            $entry = [
                'position' => $index + 1,
                'name' => $row['name'],
                'score' => (int) $row['score'],
            ];
            if ((int) $row['id'] === $user->getId()) {
                $myPlayer = $entry;
            }
            if ($index < self::RANKING_SIZE) {
                $players[] = $entry;
            }
        }
        $clanRows = $runRepository->findClanRankingByHunt($hunt);
        $myClanId = $joinClanRepository->findClanIdByUser($user);
        $clans = [];
        $myClan = null;
        foreach ($clanRows as $index => $row) {
            $entry = [
                'position' => $index + 1,
                'name' => $row['name'],
                'score' => $row['score'],
                'players' => $row['players'],
            ];
            if ((int) $row['id'] === $myClanId) {
                $myClan = $entry;
            }
            if ($index < self::CLAN_RANKING_SIZE) {
                $clans[] = $entry;
            }
        }

        return $this->json([
            'players' => $players,
            'myPlayer' => $myPlayer,
            'clans' => $clans,
            'myClan' => $myClan,
            'minClanPlayers' => ClanScore::MIN_PLAYERS,
        ]);
    }
}
