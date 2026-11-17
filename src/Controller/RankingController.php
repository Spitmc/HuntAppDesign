<?php

namespace App\Controller;

use App\Entity\Hunt;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use App\Service\RankingService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api')]
class RankingController extends AbstractController
{
    public function __construct(private readonly RankingService $rankingService)
    {
    }

    #[Route('/rankings/players', name: 'api_rankings_players', methods: ['GET'])]
    public function players(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json($this->rankingService->playerRanking($user));
    }

    #[Route('/rankings/clans', name: 'api_rankings_clans', methods: ['GET'])]
    public function clans(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json($this->rankingService->clanRanking($user));
    }

    #[Route('/hunts/{id}/rankings', name: 'api_hunt_rankings', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function hunt(Hunt $hunt, #[CurrentUser] User $user): JsonResponse
    {
        if (huntStatusEnum::HUNT_DRAFT === $hunt->getHuntStatus()) {
            throw $this->createNotFoundException('Cette chasse n\'existe pas.');
        }

        return $this->json([
            'players' => $this->rankingService->playerRanking($user, $hunt),
            'clans' => $this->rankingService->clanRanking($user, $hunt),
        ]);
    }
}
