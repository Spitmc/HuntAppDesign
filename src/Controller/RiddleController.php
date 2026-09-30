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
}
