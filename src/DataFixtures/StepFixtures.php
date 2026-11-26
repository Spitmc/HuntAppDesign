<?php

namespace App\DataFixtures;

use App\Entity\IncludeTo;
use App\Entity\Run;
use App\Factory\StepFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class StepFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $includeToRepository = $manager->getRepository(IncludeTo::class);

        foreach ($manager->getRepository(Run::class)->findAll() as $run) {
            $includeTos = $includeToRepository->findBy(['hunt' => $run->getHunt()], ['riddlePosition' => 'ASC']);
            $riddleCount = count($includeTos);
            $startedAt = $run->getRunStartedAt();
            if (0 === $riddleCount || null === $startedAt) {
                continue;
            }

            $isOngoing = Run::STATUS_ONGOING === $run->getRunStatus();
            $solvedCount = Run::STATUS_COMPLETED === $run->getRunStatus() ? $riddleCount : random_int(0, $riddleCount - 1);
            $time = $startedAt;

            foreach (array_slice($includeTos, 0, $isOngoing ? $solvedCount + 1 : $solvedCount) as $index => $includeTo) {
                $isSolved = $index < $solvedCount;
                $arrivedAt = $time->modify('+'.random_int(2, 10).' minutes');
                $solvedAt = $isSolved ? $arrivedAt->modify('+'.random_int(3, 20).' minutes') : null;

                StepFactory::createOne([
                    'run' => $run,
                    'riddle' => $includeTo->getRiddle(),
                    'arrivedAt' => $arrivedAt,
                    'solvedAt' => $solvedAt,
                    'attemptCount' => $isSolved ? random_int(1, 4) : random_int(0, 2),
                ]);
                $time = $solvedAt ?? $arrivedAt;
            }

            if (!$isOngoing) {
                $run->setRunEndedAt($time->modify('+1 minute'));
            }
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [RunFixtures::class, IncludeToFixtures::class];
    }
}
