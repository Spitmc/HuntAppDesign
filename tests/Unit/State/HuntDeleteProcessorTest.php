<?php

declare(strict_types=1);

namespace App\Tests\Unit\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Hunt;
use App\Entity\Run;
use App\Repository\RunRepository;
use App\State\HuntDeleteProcessor;
use Codeception\Test\Unit;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class HuntDeleteProcessorTest extends Unit
{
    public function testHuntWithOngoingRunIsNotDeleted(): void
    {
        $hunt = new Hunt();
        $removeProcessor = $this->createMock(ProcessorInterface::class);
        $removeProcessor->expects($this->never())->method('process');

        $this->expectException(UnprocessableEntityHttpException::class);

        $this->createProcessor($removeProcessor, $hunt, 1)->process($hunt, new Delete());
    }

    public function testHuntWithoutOngoingRunIsDeleted(): void
    {
        $hunt = new Hunt();
        $removeProcessor = $this->createMock(ProcessorInterface::class);
        $removeProcessor->expects($this->once())->method('process')->with($hunt);

        $this->createProcessor($removeProcessor, $hunt, 0)->process($hunt, new Delete());
    }

    /**
     * @param ProcessorInterface<Hunt, mixed> $removeProcessor
     */
    private function createProcessor(ProcessorInterface $removeProcessor, Hunt $hunt, int $ongoingRuns): HuntDeleteProcessor
    {
        $runRepository = $this->createMock(RunRepository::class);
        $runRepository->expects($this->once())->method('count')
            ->with(['hunt' => $hunt, 'runStatus' => Run::STATUS_ONGOING])
            ->willReturn($ongoingRuns);

        return new HuntDeleteProcessor($removeProcessor, $runRepository);
    }
}
