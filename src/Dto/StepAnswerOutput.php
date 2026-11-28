<?php

declare(strict_types=1);

namespace App\Dto;

final class StepAnswerOutput
{
    public bool $correct = false;

    public int $attemptCount = 0;

    public bool $finished = false;

    public ?int $finalScore = null;
}
