<?php

namespace App\Controller;

use App\Entity\Hunt;
use App\Entity\IncludeTo;
use App\Entity\Run;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use App\Enum\rolesEnum;
use App\Form\HuntFormType;
use App\Repository\HuntRepository;
use App\Repository\RunRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class HuntController extends AbstractController
{
    #[Route('/hunt', name: 'app_hunt')]
    public function index(HuntRepository $huntRepository, #[CurrentUser] ?User $user): Response
    {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        $hunts = $huntRepository->findByUser($user);
        if (!$hunts) {
            $this->addFlash('error', 'No hunts found for this user.');

            return $this->redirectToRoute('app_hunt_create');
        }

        return $this->render('hunt/index.html.twig', [
            'controller_name' => 'HuntController',
            'hunts' => $hunts,
        ]);
    }

    #[Route('/hunt/create', name: 'app_hunt_create', methods: ['GET', 'POST'])]
    public function create(HuntRepository $huntRepository, EntityManagerInterface $entityManager, Request $request, Security $security, #[CurrentUser] ?User $user): Response
    {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $hunt = new Hunt();
        $hunt->setHuntStatus(huntStatusEnum::HUNT_DRAFT);
        $hunt->setHuntCreatedAt(new \DateTimeImmutable());
        $hunt->setParticipant($user);
        $form = $this->createForm(HuntFormType::class, $hunt);
        $form->handleRequest($request);
        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $uploadedFile = $form->get('coverImage')->getData();
                if ($uploadedFile instanceof UploadedFile && $uploadedFile->isValid()) {
                    $hunt->setCoverImage(file_get_contents($uploadedFile->getPathname()));
                }
                $this->applyRiddleImages($form);
                $entityManager->persist($hunt);
                $entityManager->flush();
                $this->saveRiddleOrder($hunt, $form, $entityManager);
                // A player who creates a hunt becomes a designer; other roles (admin, suspended...) are kept.
                if (\in_array(rolesEnum::ROLE_PLAYER->value, $user->getRoles(), true)) {
                    $user->setRoles([rolesEnum::ROLE_DESIGNER->value]);
                    $entityManager->flush();
                    // Symfony logs out a user whose roles changed: open a new session with the new role.
                    $security->login($user, 'form_login', 'main');
                }

                return $this->redirectToRoute('app_hunt'); // Redirect to the hunt index page after successful creation
            }

            $this->addFlash('error', 'Veuillez corriger les erreurs du formulaire avant de créer la chasse.');
        }

        return $this->render('hunt/create.html.twig', [
            'huntForm' => $form,
        ]);
    }

    #[Route('/hunt/{id}/edit', name: 'app_hunt_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Hunt $hunt, Request $request, EntityManagerInterface $entityManager, #[CurrentUser] ?User $user, HuntRepository $huntRepository): Response
    {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        if (huntStatusEnum::HUNT_DRAFT !== $hunt->getHuntStatus()) {
            $this->addFlash('error', 'Cette chasse est publiée, elle ne peut plus être modifiée.');

            return $this->redirectToRoute('app_hunt');
        }
        $permission = $huntRepository->findByUserAndId($user, $hunt->getId());
        if (!$permission) {
            return $this->redirectToRoute('app_login');
        }
        $form = $this->createForm(HuntFormType::class, $hunt);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $uploadedFile = $form->get('coverImage')->getData();
            if ($uploadedFile instanceof UploadedFile && $uploadedFile->isValid()) {
                $hunt->setCoverImage(file_get_contents($uploadedFile->getPathname()));
            }
            $this->applyRiddleImages($form);
            $entityManager->flush();
            $this->saveRiddleOrder($hunt, $form, $entityManager);

            return $this->redirectToRoute('app_hunt'); // Redirect to the hunt index page after successful update
        }

        return $this->render('hunt/edit.html.twig', [
            'huntForm' => $form,
            'hunt' => $hunt,
        ]);
    }

    #[Route('/hunt/{id}/publish', name: 'app_hunt_publish', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function publish(Hunt $hunt, EntityManagerInterface $entityManager, #[CurrentUser] ?User $user, HuntRepository $huntRepository): Response
    {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        $permission = $huntRepository->findByUserAndId($user, $hunt->getId());
        if (!$permission) {
            return $this->redirectToRoute('app_login');
        }
        if (huntStatusEnum::HUNT_PUBLISHED === $hunt->getHuntStatus()) {
            $this->addFlash('info', 'Cette chasse est déjà publiée.');

            return $this->redirectToRoute('app_hunt');
        }
        $hunt->setHuntStatus(huntStatusEnum::HUNT_PUBLISHED);
        $entityManager->flush();

        return $this->redirectToRoute('app_hunt'); // Redirect to the hunt index page after successful publication
    }

    #[Route('/hunt/{id}/unpublish', name: 'app_hunt_unpublish', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function unpublish(Hunt $hunt, EntityManagerInterface $entityManager, #[CurrentUser] ?User $user, HuntRepository $huntRepository, RunRepository $runRepository): Response
    {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        $permission = $huntRepository->findByUserAndId($user, $hunt->getId());
        if (!$permission) {
            return $this->redirectToRoute('app_login');
        }
        if ($this->hasOngoingRuns($hunt, $runRepository)) {
            $this->addFlash('error', 'Des joueurs ont une partie en cours sur cette chasse, elle ne peut pas être dépubliée.');

            return $this->redirectToRoute('app_hunt');
        }
        $hunt->setHuntStatus(huntStatusEnum::HUNT_DRAFT);
        $entityManager->flush();
        $this->addFlash('success', 'La chasse a été dépubliée et peut être modifiée.');

        return $this->redirectToRoute('app_hunt');
    }

    #[Route('/hunt/{id}/archive', name: 'app_hunt_archive', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function archive(Hunt $hunt, EntityManagerInterface $entityManager, #[CurrentUser] ?User $user, HuntRepository $huntRepository, RunRepository $runRepository): Response
    {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        $permission = $huntRepository->findByUserAndId($user, $hunt->getId());
        if (!$permission) {
            return $this->redirectToRoute('app_login');
        }
        if ($this->hasOngoingRuns($hunt, $runRepository)) {
            $this->addFlash('error', 'Des joueurs ont une partie en cours sur cette chasse, elle ne peut pas être archivée.');

            return $this->redirectToRoute('app_hunt');
        }
        $hunt->setHuntStatus(huntStatusEnum::HUNT_ARCHIVED);
        $entityManager->flush();

        return $this->redirectToRoute('app_hunt');
    }

    #[Route('/hunt/archived', name: 'app_hunt_archived', methods: ['GET'])]
    public function archived(HuntRepository $huntRepository, #[CurrentUser] ?User $user): Response
    {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        $archivedHunts = $huntRepository->findByUserArchived($user);

        if (!$archivedHunts) {
            $this->addFlash('error', 'No hunts archived for this user.');

            return $this->redirectToRoute('app_hunt');
        }

        return $this->render('hunt/archived.html.twig', [
            'controller_name' => 'HuntController',
            'archivedHunts' => $archivedHunts,
        ]);
    }

    #[Route('/hunt/{id}/delete', name: 'app_hunt_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Hunt $hunt, EntityManagerInterface $entityManager, #[CurrentUser] ?User $user, HuntRepository $huntRepository, RunRepository $runRepository): Response
    {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        $permission = $huntRepository->findByUserAndId($user, $hunt->getId());
        if (!$permission) {
            return $this->redirectToRoute('app_login');
        }
        if ($this->hasOngoingRuns($hunt, $runRepository)) {
            $this->addFlash('error', 'Des joueurs ont une partie en cours sur cette chasse, elle ne peut pas être supprimée.');

            return $this->redirectToRoute('app_hunt');
        }
        $entityManager->remove($hunt);
        $entityManager->flush();

        return $this->redirectToRoute('app_hunt');
    }

    private function applyRiddleImages(FormInterface $form): void
    {
        foreach ($form->get('riddles') as $riddleForm) {
            $file = $riddleForm->get('riddleImage')->getData();
            if ($file instanceof UploadedFile && $file->isValid()) {
                $riddleForm->getData()->setRiddleImage(file_get_contents($file->getPathname()));
            }
        }
    }

    private function saveRiddleOrder(Hunt $hunt, FormInterface $form, EntityManagerInterface $entityManager): void
    {
        $ordered = [];
        foreach ($form->get('riddles') as $riddleForm) {
            $ordered[] = [(int) $riddleForm->get('riddlePosition')->getData(), $riddleForm->getData()];
        }
        usort($ordered, fn (array $a, array $b) => $a[0] <=> $b[0]);

        // (hunt, position) is unique: delete the old rows first, then create the new ones
        foreach ($hunt->getIncludeTos()->toArray() as $includeTo) {
            $hunt->removeIncludeTo($includeTo);
            $entityManager->remove($includeTo);
        }
        $entityManager->flush();

        foreach ($ordered as $index => [, $riddle]) {
            $includeTo = new IncludeTo()->setRiddle($riddle)->setRiddlePosition($index + 1);
            $hunt->addIncludeTo($includeTo);      // renseigne aussi la chasse côté IncludeTo
            $entityManager->persist($includeTo);
        }
        $entityManager->flush();
    }

    private function hasOngoingRuns(Hunt $hunt, RunRepository $runRepository): bool
    {
        return $runRepository->count(['hunt' => $hunt, 'runStatus' => Run::STATUS_ONGOING]) > 0;
    }
}
