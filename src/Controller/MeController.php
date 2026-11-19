<?php

namespace App\Controller;

use App\Entity\BeFriend;
use App\Entity\Run;
use App\Entity\User;
use App\Enum\friendshipStatusEnum;
use App\Repository\JoinClanRepository;
use App\Repository\PrivateMessageRepository;
use App\Repository\RunRepository;
use Doctrine\Common\Collections\Collection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/me')]
class MeController extends AbstractController
{
    #[Route('', name: 'api_me', methods: ['GET'])]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json([
            'id' => $user->getId(),
            'email' => $user->getUserEmail(),
            'nickname' => $user->getUserNickname(),
            'firstName' => $user->getUserFirstName(),
            'lastName' => $user->getUserLastName(),
            'role' => $user->getRole(),
            'registeredAt' => $user->getRegisteredAt()?->format(\DATE_ATOM),
        ]);
    }

    #[Route('/friends', name: 'api_me_friends', methods: ['GET'])]
    public function friends(#[CurrentUser] User $user): JsonResponse
    {
        $data = [];
        foreach ([...$user->getRequested()->toArray(), ...$user->getAddressed()->toArray()] as $friendship) {
            $friend = $friendship->getFriendOf($user);
            if (null === $friend || friendshipStatusEnum::ACCEPTED->value !== $friendship->getFriendshipStatus()) {
                continue;
            }

            $data[] = [
                'id' => $friendship->getId(),
                'since' => $friendship->getRespondedAt()?->format(\DATE_ATOM),
                'friend' => [
                    'id' => $friend->getId(),
                    'nickname' => $friend->getUserNickname(),
                ],
            ];
        }

        usort($data, static fn (array $a, array $b): int => strcasecmp((string) $a['friend']['nickname'], (string) $b['friend']['nickname']));

        return $this->json($data);
    }

    #[Route('/friend_requests', name: 'api_me_friend_requests', methods: ['GET'])]
    public function friendRequests(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json([
            'received' => $this->pendingRequests($user->getAddressed(), $user),
            'sent' => $this->pendingRequests($user->getRequested(), $user),
        ]);
    }

    /**
     * @param Collection<int, BeFriend> $friendships
     *
     * @return list<array<string, mixed>>
     */
    private function pendingRequests(Collection $friendships, User $user): array
    {
        $data = [];
        foreach ($friendships as $friendship) {
            $other = $friendship->getFriendOf($user);
            if (null === $other || friendshipStatusEnum::PENDING->value !== $friendship->getFriendshipStatus()) {
                continue;
            }

            $data[] = [
                'id' => $friendship->getId(),
                'requestedAt' => $friendship->getRequestedAt()?->format(\DATE_ATOM),
                'user' => [
                    'id' => $other->getId(),
                    'nickname' => $other->getUserNickname(),
                ],
            ];
        }

        return $data;
    }

    #[Route('/conversations', name: 'api_me_conversations', methods: ['GET'])]
    public function conversations(#[CurrentUser] User $user, PrivateMessageRepository $privateMessageRepository): JsonResponse
    {
        $data = [];
        foreach ($privateMessageRepository->findInvolving($user) as $message) {
            $other = $message->getSender()?->getId() === $user->getId() ? $message->getReceiver() : $message->getSender();
            if (null === $other || $other->getId() === $user->getId() || isset($data[$other->getId()])) {
                continue;
            }

            $data[$other->getId()] = [
                'user' => [
                    'id' => $other->getId(),
                    'nickname' => $other->getUserNickname(),
                ],
                'lastMessage' => [
                    'content' => $message->getPrivateMessageContent(),
                    'sentAt' => $message->getPrivateMessageSentAt()?->format(\DATE_ATOM),
                    'senderId' => $message->getSenderId(),
                ],
            ];
        }

        return $this->json(array_values($data));
    }

    #[Route('/runs', name: 'api_me_runs', methods: ['GET'])]
    public function runs(#[CurrentUser] User $user, RunRepository $runRepository): JsonResponse
    {
        $runs = $runRepository->findBy(
            ['player' => $user, 'runStatus' => Run::STATUS_COMPLETED],
            ['runEndedAt' => 'DESC'],
        );

        $data = [];
        foreach ($runs as $run) {
            $hunt = $run->getHunt();
            if (null === $hunt) {
                continue;
            }

            $data[] = [
                'id' => $run->getId(),
                'startedAt' => $run->getRunStartedAt()?->format(\DATE_ATOM),
                'endedAt' => $run->getRunEndedAt()?->format(\DATE_ATOM),
                'finalScore' => $run->getFinalScore(),
                'hunt' => [
                    'id' => $hunt->getId(),
                    'title' => $hunt->getHuntTitle(),
                    'difficulty' => $hunt->getDifficultyLevel()?->value,
                    'riddleCount' => $hunt->getRiddles()->count(),
                ],
            ];
        }

        return $this->json($data);
    }

    #[Route('/runs/ongoing', name: 'api_me_runs_ongoing', methods: ['GET'])]
    public function ongoingRuns(#[CurrentUser] User $user, RunRepository $runRepository): JsonResponse
    {
        $runs = $runRepository->findBy(
            ['player' => $user, 'runStatus' => Run::STATUS_ONGOING],
            ['runStartedAt' => 'DESC'],
        );

        $data = [];
        foreach ($runs as $run) {
            $hunt = $run->getHunt();
            if (null === $hunt) {
                continue;
            }

            $data[] = [
                'id' => $run->getId(),
                'startedAt' => $run->getRunStartedAt()?->format(\DATE_ATOM),
                'solvedCount' => $run->getSteps()->filter(static fn ($step) => null !== $step->getSolvedAt())->count(),
                'hunt' => [
                    'id' => $hunt->getId(),
                    'title' => $hunt->getHuntTitle(),
                    'riddleCount' => $hunt->getIncludeTos()->count(),
                ],
            ];
        }

        return $this->json($data);
    }

    #[Route('/clan', name: 'api_me_clan', methods: ['GET'])]
    public function clan(#[CurrentUser] User $user, JoinClanRepository $joinClanRepository): JsonResponse
    {
        $joinClan = $joinClanRepository->findOneBy(['userRelation' => $user]);

        return $this->json(['clanId' => $joinClan?->getClan()?->getId()]);
    }
}
