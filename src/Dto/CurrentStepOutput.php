<?php

declare(strict_types=1);

namespace App\Dto;

use App\Enum\riddleTypeEnum;

final class CurrentStepOutput
{
    public ?int $stepId = null;

    public int $position = 0;

    public int $total = 0;

    public ?\DateTimeImmutable $arrivedAt = null;

    public int $attemptCount = 0;

    public ?string $riddleTitle = null;

    public ?string $riddleStatement = null;

    public ?string $riddleHint = null;

    public ?riddleTypeEnum $riddleType = null;

    public ?int $riddlePoints = null;

    public ?int $riddleEstimatedMinutes = null;

    public ?int $toleranceRadiusMeters = null;

    /**
     * @var array{label: ?string, latitude: ?float, longitude: ?float}|null
     */
    public ?array $location = null;

    /**
     * @var list<array{id: ?int, label: ?string}>
     */
    public array $choices = [];
}
