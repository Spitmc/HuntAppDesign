<?php

namespace App\Controller;

use App\Entity\Hunt;
use App\Entity\JoinClan;
use App\Entity\Run;
use App\Entity\User;
use App\Enum\huntStatusEnum;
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
    public function score(#[CurrentUser] User $user, EntityManagerInterface $em): JsonResponse
    {
        $rows = $em->createQuery(
            'SELECT IDENTITY(r.player) AS userId, u.userNickname AS nickname,
                    COALESCE(SUM(r.finalScore), 0) AS score, COUNT(r.id) AS completedHunts
             FROM App\Entity\Run r JOIN r.player u
             WHERE r.runStatus = :status
             GROUP BY r.player, u.userNickname
             ORDER BY score DESC, u.userNickname ASC'
        )->setParameter('status', Run::STATUS_COMPLETED)->getArrayResult();

        $ranking = [];
        $me = ['position' => \count($rows) + 1, 'nickname' => $user->getUserNickname(), 'score' => 0, 'completedHunts' => 0];

        foreach ($rows as $index => $row) {
            $entry = [
                'position' => $index + 1,
                'nickname' => $row['nickname'],
                'score' => (int) $row['score'],
                'completedHunts' => (int) $row['completedHunts'],
            ];
            if ((int) $row['userId'] === $user->getId()) {
                $me = $entry;
            }
            if ($index < self::RANKING_SIZE) {
                $ranking[] = $entry;
            }
        }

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
            'me' => $me,
            'ranking' => $ranking,
            'stats' => [
                'playMinutes' => intdiv($playSeconds, 60),
                'malusMinutes' => intdiv($malusSeconds, 60),
                'huntCount' => \count($runs),
                'precision' => $attempts > 0 ? (int) round($solved / $attempts * 100) : null,
            ],
        ]);
    }

    #[Route('/api/hunts/{id}/score', name: 'api_hunt_score', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function huntScore(Hunt $hunt, #[CurrentUser] User $user, EntityManagerInterface $em): JsonResponse
    {
        if (huntStatusEnum::HUNT_PUBLISHED !== $hunt->getHuntStatus()) {
            throw $this->createNotFoundException('Cette chasse n\'est pas disponible.');
        }
        $playerRows = $em->createQuery(
            'SELECT IDENTITY(r.player) AS id, u.userNickname AS name,
                    COALESCE(MAX(r.finalScore), 0) AS score
             FROM App\Entity\Run r JOIN r.player u
             WHERE r.hunt = :hunt AND r.runStatus = :status
             GROUP BY r.player, u.userNickname
             ORDER BY score DESC, u.userNickname ASC'
        )
            ->setParameter('hunt', $hunt)
            ->setParameter('status', Run::STATUS_COMPLETED)
            ->getArrayResult();
        $players = [];
        $myPlayer = null;
        foreach ($playerRows as $index => $row) {
            $entry = [
                'position' => $index + 1,
                'name' => (string) $row['name'],
                'score' => (int) $row['score'],
            ];
            if ((int) $row['id'] === $user->getId()) {
                $myPlayer = $entry;
            }
            if ($index < self::RANKING_SIZE) {
                $players[] = $entry;
            }
        }
        $clanRows = $em->createQuery(
            'SELECT IDENTITY(r.clan) AS id, c.clanName AS name,
                    COALESCE(SUM(r.finalScore), 0) AS score
             FROM App\Entity\Run r JOIN r.clan c
             WHERE r.hunt = :hunt AND r.runStatus = :status
             GROUP BY r.clan, c.clanName
             ORDER BY score DESC, c.clanName ASC'
        )
            ->setParameter('hunt', $hunt)
            ->setParameter('status', Run::STATUS_COMPLETED)
            ->getArrayResult();
        $myClanId = $em->getRepository(JoinClan::class)
            ->findOneBy(['userRelation' => $user])
            ?->getClan()
            ?->getId();
        $clans = [];
        $myClan = null;
        foreach ($clanRows as $index => $row) {
            $entry = [
                'position' => $index + 1,
                'name' => (string) $row['name'],
                'score' => (int) $row['score'],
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
        ]);
    }
}
