<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Riddle;
use App\Enum\riddleTypeEnum;

final class AnswerChecker
{
    private const int DEFAULT_TOLERANCE_METERS = 50;

    private const int EARTH_RADIUS_METERS = 6371000;

    public function isCorrect(Riddle $riddle, string $answer): bool
    {
        return match ($riddle->getRiddleType()) {
            riddleTypeEnum::RIDDLE_TYPE_TEXT => $this->normalize($answer) === $this->normalize((string) $riddle->getExpectedAnswer()),
            riddleTypeEnum::RIDDLE_TYPE_QR => trim($answer) === trim((string) $riddle->getExpectedAnswer()),
            riddleTypeEnum::RIDDLE_TYPE_MCQ => $this->isCorrectChoice($riddle, $answer),
            riddleTypeEnum::RIDDLE_TYPE_GPS => $this->isCloseEnough($riddle, $answer),
            null => false,
        };
    }

    private function normalize(string $text): string
    {
        return mb_strtolower((string) preg_replace('/\s+/', ' ', trim($text)));
    }

    private function isCorrectChoice(Riddle $riddle, string $answer): bool
    {
        foreach ($riddle->getChoices() as $choice) {
            if ((string) $choice->getId() === trim($answer)) {
                return true === $choice->isCorrect();
            }
        }

        return false;
    }

    private function isCloseEnough(Riddle $riddle, string $answer): bool
    {
        $location = $riddle->getLocation();
        $coordinates = explode(',', $answer);
        if (null === $location || 2 !== \count($coordinates) || !is_numeric(trim($coordinates[0])) || !is_numeric(trim($coordinates[1]))) {
            return false;
        }

        $latitude = deg2rad((float) $coordinates[0]);
        $longitude = deg2rad((float) $coordinates[1]);
        $targetLatitude = deg2rad((float) $location->getLatitude());
        $targetLongitude = deg2rad((float) $location->getLongitude());

        $haversine = sin(($targetLatitude - $latitude) / 2) ** 2
            + cos($latitude) * cos($targetLatitude) * sin(($targetLongitude - $longitude) / 2) ** 2;
        $distance = 2 * self::EARTH_RADIUS_METERS * asin(min(1.0, sqrt($haversine)));

        return $distance <= ($riddle->getToleranceRadiusMeters() ?? self::DEFAULT_TOLERANCE_METERS);
    }
}
