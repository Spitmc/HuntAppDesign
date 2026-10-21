<?php

namespace App\Controller;

use App\Entity\Location;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class LocationController extends AbstractController
{
    /**
     * Creates a Location from a click on the riddle map (called with fetch() by riddle-entry_controller.js).
     * Expects {"label": string, "latitude": float, "longitude": float, "_token": string}.
     */
    #[Route('/location/create', name: 'app_location_create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $entityManager, ValidatorInterface $validator, LoggerInterface $logger, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return new JsonResponse(['error' => 'Connexion requise.'], Response::HTTP_UNAUTHORIZED);
        }

        try {
            $data = $request->toArray();
        } catch (\Throwable) {
            return new JsonResponse(['error' => 'Requête invalide.'], Response::HTTP_BAD_REQUEST);
        }

        if (!$this->isCsrfTokenValid('create_location', (string) ($data['_token'] ?? ''))) {
            return new JsonResponse(['error' => 'Jeton de sécurité invalide, rechargez la page.'], Response::HTTP_FORBIDDEN);
        }

        if (!is_numeric($data['latitude'] ?? null) || !is_numeric($data['longitude'] ?? null)) {
            return new JsonResponse(['error' => 'Coordonnées invalides.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $longitude = fmod(fmod((float) $data['longitude'] + 180.0, 360.0) + 360.0, 360.0) - 180.0;

        $location = new Location();
        $location->setLocationLabel(trim((string) ($data['label'] ?? '')))
            ->setLatitude((float) $data['latitude'])
            ->setLongitude($longitude);

        $violations = $validator->validate($location);
        if (count($violations) > 0) {
            return new JsonResponse(
                ['error' => sprintf('%s : %s', $violations[0]->getPropertyPath(), $violations[0]->getMessage())],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        try {
            $entityManager->persist($location);
            $entityManager->flush();
        } catch (\Throwable $exception) {
            $logger->error('Location creation failed: '.$exception->getMessage(), ['exception' => $exception]);

            // The real message is only shown in debug mode
            return new JsonResponse(
                ['error' => $this->getParameter('kernel.debug') ? $exception->getMessage() : 'Enregistrement impossible.'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
        // $entityManager->persist($location);
        // $entityManager->flush();

        return new JsonResponse([
            'id' => $location->getId(),
            'label' => $location->getLocationLabel(),
            'latitude' => $location->getLatitude(),
            'longitude' => $location->getLongitude(),
        ], Response::HTTP_CREATED);
    }
}
