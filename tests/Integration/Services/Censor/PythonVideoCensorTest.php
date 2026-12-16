<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Censor;

use App\Constants\Config\CensorConfigEntry;
use App\Exceptions\Censor\VideoCensorException;
use App\Services\Censor\CensorHintService;
use App\Services\Censor\PythonVideoCensorService;
use App\Services\Censor\VideoCensorInterface;
use App\Services\Contracts\ConfigServiceInterface;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Tests\DatabaseTestCase;
use Tests\Support\Censor\UsesCensorProcessTrait;

final class PythonVideoCensorTest extends DatabaseTestCase
{
    use UsesCensorProcessTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureCensorProcess();
        $this->censorProcess->disk->put('input.mp4', $this->censorProcess->fixture());
    }

    public function testUnknownTeamsHaveNoUploadHint(): void
    {
        self::assertFalse($this->app->make(CensorHintService::class)->appliesTo(null));
    }

    public function testAnUnavailableProcessorCannotBeCalledDirectly(): void
    {
        $this->configureCensorProcess(available: false);
        $this->expectException(VideoCensorException::class);

        $this->app->make(VideoCensorInterface::class)->censor('input', 'output');
    }

    #[TestWith(['empty-output'])]
    #[TestWith(['missing-output'])]
    #[TestWith(['malformed-report'])]
    public function testOutputFaultsAreAppliedOnlyAfterRealMediaProcessing(string $mode): void
    {
        $this->configureCensorProcess(mode: $mode);
        $source = $this->censorProcess->disk->path('input.mp4');
        $target = $this->censorProcess->disk->path('output.mp4');

        try {
            $result = $this->app->make(VideoCensorInterface::class)->censor($source, $target);
            self::assertSame('malformed-report', $mode);
            self::assertSame(0, $result->framesLookedAt);
            self::assertSame(0, $result->regionsBlurred);
            $this->censorProcess->assertTransformed($source, $target);
        } catch (VideoCensorException $exception) {
            self::assertContains($mode, ['empty-output', 'missing-output']);
            self::assertSame('Blurring produced no usable file.', $exception->getMessage());
            if ($mode === 'empty-output') {
                self::assertSame(0, filesize($target));
            } else {
                self::assertFileDoesNotExist($target);
            }
        }

        $state = json_decode(file_get_contents($target.'.state.json'), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('completed', $state['status']);
        self::assertGreaterThan(0, $state['frames']);
        self::assertFileDoesNotExist($target.'.processing.mp4');
        self::assertFileDoesNotExist($target.'.progress');
    }

    public function testProcessingFailureLogsOnlyTheTechnicalExitCode(): void
    {
        $this->censorProcess->disk->put('private-upload.mp4', 'invalid media');
        Log::spy();

        try {
            $this->app->make(VideoCensorInterface::class)->censor(
                $this->censorProcess->disk->path('private-upload.mp4'),
                $this->censorProcess->disk->path('output.mp4'),
            );
            self::fail('Invalid media must fail processing.');
        } catch (VideoCensorException $exception) {
            self::assertSame('The video could not be blurred.', $exception->getMessage());
        }

        Log::shouldHaveReceived('warning')->once()->withArgs(
            static fn (string $message, array $context): bool => $message === 'Blurring a video failed'
                && array_keys($context) === ['exit_code']
                && is_int($context['exit_code'])
                && $context['exit_code'] !== 0,
        );
    }

    public function testNothingRunsWhileTheBlurringIsSwitchedOff(): void
    {
        $this->app->make(ConfigServiceInterface::class)->set(CensorConfigEntry::ENABLED, false, 'censor', 'bool');
        $processor = $this->app->make(VideoCensorInterface::class);

        self::assertTrue($processor->isInstalled());
        self::assertFalse($processor->isAvailable());
        self::assertSame(['input.mp4', 'runtime.json'], $this->censorProcess->disk->files());
    }

    public function testDatabaseTimeoutStopsTheProcessingCommand(): void
    {
        $this->configureCensorProcess(mode: 'timeout');
        $this->app->make(ConfigServiceInterface::class)->set(CensorConfigEntry::TIMEOUT, 2, 'censor', 'int');
        $target = $this->censorProcess->disk->path('output.mp4');

        try {
            $this->app->make(VideoCensorInterface::class)->censor(
                $this->censorProcess->disk->path('input.mp4'),
                $target
            );
            self::fail('Ongoing media processing must be stopped by the database timeout.');
        } catch (VideoCensorException $exception) {
            self::assertSame('Blurring took too long and was stopped.', $exception->getMessage());
            self::assertInstanceOf(ProcessTimedOutException::class, $exception->getPrevious());
            $this->censorProcess->assertStopped($target);
        }
    }

    public function testResolvedProcessorUsesFreshDatabaseSettingsForEachInvocation(): void
    {
        $processor = $this->app->make(VideoCensorInterface::class);
        self::assertInstanceOf(PythonVideoCensorService::class, $processor);
        $config = $this->app->make(ConfigServiceInterface::class);
        $source = $this->censorProcess->disk->path('input.mp4');
        $target = $this->censorProcess->disk->path('output.mp4');
        $config->set(CensorConfigEntry::FRAME_STEP, 5, 'censor', 'int');
        $config->set(CensorConfigEntry::COLUMNS, 4, 'censor', 'int');
        $config->set(CensorConfigEntry::ROWS, 3, 'censor', 'int');
        $config->set(CensorConfigEntry::CONFIDENCE, 0.4, 'censor', 'float');
        $config->set(CensorConfigEntry::MARGIN, 0.5, 'censor', 'float');
        $config->set(CensorConfigEntry::THREADS, 3, 'censor', 'int');

        $result = $processor->censor($source, $target);

        $arguments = json_decode(file_get_contents($target.'.arguments.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach (['frame-step' => '5',
             'columns' => '4',
             'rows' => '3',
             'confidence' => '0.4',
             'margin' => '0.5',
             'threads' => '3'] as $name => $value) {
            self::assertSame($value, $arguments[$name]);
        }
        self::assertSame($source, $arguments['input']);
        self::assertSame($target, $arguments['output']);
        self::assertSame($this->censorProcess->disk->path('runtime.json'), $arguments['model']);
        self::assertGreaterThan(0, $result->framesLookedAt);
        self::assertSame($result->framesLookedAt, $result->regionsBlurred);
        $this->censorProcess->assertTransformed($source, $target);

        $config->set(CensorConfigEntry::FRAME_STEP, 8, 'censor', 'int');
        $processor->censor($source, $target);

        self::assertSame('8', json_decode(file_get_contents($target.'.arguments.json'), true)['frame-step']);
        $this->censorProcess->assertTransformed($source, $target);
    }
}
