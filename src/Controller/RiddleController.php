<?php

namespace App\Controller;

use App\Entity\Riddle;
use App\Form\RiddleFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RiddleController extends AbstractController
{
    #[Route('/riddle/create', name: 'app_riddle_create', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $riddle = new Riddle();
        $form = $this->createForm(RiddleFormType::class, $riddle);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($riddle);
            $entityManager->flush();

            return $this->redirectToRoute('app_home'); // Temporary redirect to home page after successful creation
        }

        return $this->render('riddle/create.html.twig', [
            'riddleForm' => $form,
        ]);
    }

    #[Route('/riddle/update/{id}', name: 'app_riddle_update', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function update(Request $request, EntityManagerInterface $entityManager, Riddle $riddle): Response
    {
        $form = $this->createForm(RiddleFormType::class, $riddle);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_home'); // Temporary redirect to home page after successful update
        }

        return $this->render('riddle/update.html.twig', [
            'riddleForm' => $form,
            'riddle' => $riddle,
        ]);
    }

    #[Route('/riddle/delete/{id}', name: 'app_riddle_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, EntityManagerInterface $entityManager, Riddle $riddle): Response
    {
        if ($this->isCsrfTokenValid('delete'.$riddle->getId(), $request->request->get('_token'))) {
            $entityManager->remove($riddle);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_home'); // Temporary redirect to home page after successful deletion
    }
}
