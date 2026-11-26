<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Validator\ValidatorInterface;


class MeEmailController extends AbstractController
{
    #[Route('/api/me/email', name: 'api_me_email', methods: ['POST'])]
    public function __invoke(
        #[CurrentUser] User $user,
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        JWTTokenManagerInterface $jwtManager,
    ): JsonResponse {
        $body = json_decode($request->getContent(), true);
        $email = \is_array($body) && \is_string($body['email'] ?? null) ? trim($body['email']) : '';
        $password = \is_array($body) && \is_string($body['password'] ?? null) ? $body['password'] : '';

        if (!$passwordHasher->isPasswordValid($user, $password)) {
            return $this->error('Le mot de passe est incorrect.');
        }

        $owner = $userRepository->findOneBy(['userEmail' => $email]);
        if (null !== $owner && $owner !== $user) {
            return $this->error('Cette adresse email est déjà utilisée.');
        }

        $previousEmail = (string) $user->getUserEmail();
        $user->setUserEmail($email);
        $violations = $validator->validateProperty($user, 'userEmail');
        if (\count($violations) > 0) {
            // The user is managed by Doctrine: restore the address so that no later flush saves it.
            $user->setUserEmail($previousEmail);

            return $this->error((string) $violations->get(0)->getMessage());
        }

        $entityManager->flush();

        return $this->json(['token' => $jwtManager->create($user)]);
    }

    private function error(string $message): JsonResponse
    {
        return $this->json(['detail' => $message], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
