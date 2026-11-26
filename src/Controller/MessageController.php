<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\Team;
use App\Entity\User;
use App\Form\TeamMessageType;
use App\Repository\MessageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class MessageController extends AbstractController
{
    #[Route('/team/{id}/messages', name: 'app_team_messages', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function index(
        Team $team,
        Request $request,
        MessageRepository $messageRepository,
        EntityManagerInterface $entityManager,
        #[CurrentUser] ?User $user,
    ): Response {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $membership = $team->findBelongTo($user);
        if (null === $membership) {
            throw $this->createAccessDeniedException('Vous ne faites pas partie de cette équipe.');
        }

        // Sender, team and date are set before validation: they never come from the form.
        $message = new Message()
            ->setSender($user)
            ->setTeam($team)
            ->setSendAt(new \DateTimeImmutable());

        $form = $this->createForm(TeamMessageType::class, $message);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $entityManager->persist($message);
                $entityManager->flush();

                return $this->redirectToRoute('app_team_messages', ['id' => $team->getId()]);
            }

            $this->addFlash('error', 'Le message n\'a pas pu être envoyé.');
        }

        // Opening the thread marks every message as read for this member.
        $membership->setLastReadAt(new \DateTimeImmutable());
        $entityManager->flush();

        return $this->render('message/index.html.twig', [
            'team' => $team,
            'messages' => $messageRepository->findLatestByTeam($team),
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/team/{id}/messages/{messageId}/delete', name: 'app_team_message_delete', requirements: ['id' => '\d+', 'messageId' => '\d+'], methods: ['POST'])]
    public function delete(
        Team $team,
        #[MapEntity(id: 'messageId')] Message $message,
        Request $request,
        EntityManagerInterface $entityManager,
        #[CurrentUser] ?User $user,
    ): Response {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        if ($message->getTeam()?->getId() !== $team->getId()) {
            throw $this->createNotFoundException('Message introuvable dans cette équipe.');
        }

        $isAuthor = $message->getSender()?->getId() === $user->getId();
        if (!$isAuthor && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Vous ne pouvez supprimer que vos propres messages.');
        }

        if (!$this->isCsrfTokenValid('delete-message-'.$message->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide, le message n\'a pas été supprimé.');

            return $this->redirectToRoute('app_team_messages', ['id' => $team->getId()]);
        }

        $entityManager->remove($message);
        $entityManager->flush();
        $this->addFlash('success', 'Message supprimé.');

        return $this->redirectToRoute('app_team_messages', ['id' => $team->getId()]);
    }
}
