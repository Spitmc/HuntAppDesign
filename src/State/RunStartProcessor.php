<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Hunt;
use App\Entity\Run;
use App\Entity\User;
use App\Enum\huntStatusEnum;
use App\Repository\HuntRepository;
use App\Repository\IncludeToRepository;
use App\Repository\JoinClanRepository;
use App\Repository\RunRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<null, Run>
 */
final readonly class RunStartProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private HuntRepository $huntRepository,
        private RunRepository $runRepository,
        private IncludeToRepository $includeToRepository,
        private JoinClanRepository $joinClanRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Run
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('The connected user is missing.');
        }

        if ($this->security->isGranted('ROLE_DESIGNER')) {
            throw new AccessDeniedHttpException('Les concepteurs ne peuvent pas jouer.');
        }

        $hunt = $this->huntRepository->find($uriVariables['huntId']);
        if (!$hunt instanceof Hunt) {
            throw new NotFoundHttpException('Cette chasse n\'existe pas.');
        }

        if (huntStatusEnum::HUNT_PUBLISHED !== $hunt->getHuntStatus()) {
            throw new UnprocessableEntityHttpException('Cette chasse n\'est pas disponible.');
        }

        if (null !== $this->runRepository->findOneBy(['player' => $user, 'hunt' => $hunt, 'runStatus' => Run::STATUS_ONGOING])) {
            throw new UnprocessableEntityHttpException('Vous avez déjà une partie en cours sur cette chasse.');
        }

        $riddle = $this->includeToRepository->findOneBy(['hunt' => $hunt], ['riddlePosition' => 'ASC'])?->getRiddle();
        if (null === $riddle) {
            throw new UnprocessableEntityHttpException('Cette chasse n\'a pas encore d\'énigme.');
        }

        $clan = null;
        $request = $context['request'] ?? null;
        if ($request instanceof Request && 'team' === $request->query->get('mode')) {
            $clan = $this->joinClanRepository->findOneBy(['userRelation' => $user])?->getClan();
            if (null === $clan) {
                throw new UnprocessableEntityHttpException('Vous devez faire partie d\'une équipe pour jouer en équipe.');
            }
        }

        $run = new Run()
            ->setPlayer($user)
            ->setHunt($hunt)
            ->setClan($clan)
            ->setRunStatus(Run::STATUS_ONGOING)
            ->setRunStartedAt(new \DateTimeImmutable());

        $this->entityManager->persist($run);
        $this->entityManager->persist($run->startStep($riddle));
        $this->entityManager->flush();

        return $run;
    }
}
