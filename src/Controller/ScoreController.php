<?php

namespace App\Controller;

use App\Entity\Hunt;
use App\Entity\Run;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use App\Service\RankingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class ScoreController extends AbstractController
{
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
    public function huntScore(Hunt $hunt, #[CurrentUser] User $user, RankingService $rankingService): JsonResponse
    {
        if (huntStatusEnum::HUNT_PUBLISHED !== $hunt->getHuntStatus()) {
            throw $this->createNotFoundException('Cette chasse n\'est pas disponible.');
        }

        return $this->json($rankingService->huntRanking($user, $hunt));
    }
}
