<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\Team;
use App\Entity\User;
use App\Enum\rolesEnum;
use App\Form\TeamMessageType;
use App\Repository\BelongToRepository;
use App\Repository\MessageRepository;
use App\Security\Voter\TeamVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(rolesEnum::ROLE_DESIGNER->value)]
#[Route('/team/{id}/messages', requirements: ['id' => '\d+'])]
final class MessageController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BelongToRepository $belongToRepository,
    ) {
    }

    #[Route('', name: 'app_team_messages', methods: ['GET', 'POST'])]
    #[IsGranted(TeamVoter::VIEW, 'team')]
    public function index(Team $team, Request $request, MessageRepository $messageRepository, #[CurrentUser] User $user): Response
    {
        // Sender, team and date are set before validation: they never come from the form.
        $message = new Message()
            ->setSender($user)
            ->setTeam($team)
            ->setSendAt(new \DateTimeImmutable());

        $form = $this->createForm(TeamMessageType::class, $message);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $this->entityManager->persist($message);
                $this->entityManager->flush();

                return $this->redirectToRoute('app_team_messages', ['id' => $team->getId()]);
            }

            $this->addFlash('error', 'Le message n\'a pas pu être envoyé.');
        }

        // Opening the thread marks every message as read for this member (an admin may not be a member).
        $this->belongToRepository->findMembership($user, $team)?->setLastReadAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $this->render('message/index.html.twig', [
            'team' => $team,
            'messages' => $messageRepository->findLatestByTeam($team),
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{messageId}/delete', name: 'app_team_message_delete', requirements: ['messageId' => '\d+'], methods: ['POST'])]
    #[IsGranted(TeamVoter::VIEW, 'team')]
    public function delete(Team $team, #[MapEntity(id: 'messageId')] Message $message, Request $request, #[CurrentUser] User $user): Response
    {
        if ($message->getTeam()?->getId() !== $team->getId()) {
            throw $this->createNotFoundException('This message is not part of this team.');
        }

        $isAuthor = $message->getSender()?->getId() === $user->getId();
        if (!$isAuthor && !$this->isGranted(rolesEnum::ROLE_ADMIN->value)) {
            throw $this->createAccessDeniedException('You can only delete your own messages.');
        }

        if (!$this->isCsrfTokenValid('delete-message-'.$message->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $this->entityManager->remove($message);
        $this->entityManager->flush();
        $this->addFlash('success', 'Message supprimé.');

        return $this->redirectToRoute('app_team_messages', ['id' => $team->getId()]);
    }
}
