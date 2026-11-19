<?php

namespace App\Controller;

use App\Entity\User;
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
}
