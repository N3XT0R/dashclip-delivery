<?php

declare(strict_types=1);

namespace Tests\Support\Censor;

use App\Constants\Config\CensorConfigEntry;
use App\Services\Censor\VideoCensorInterface;
use App\Services\Contracts\ConfigServiceInterface;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Assert;
use Symfony\Component\Process\Process;

/** Concrete files and configuration for the accepted media-process contract, never ONNX. */
final class CensorProcessService
{
    public readonly FilesystemAdapter $disk;

    public function __construct()
    {
        $this->disk = Storage::build([
            'driver' => 'local',
            'root' => storage_path('framework/testing/censor-'.Str::uuid()),
        ]);
    }

    /** Configure the actual container binding and persist the enabled setting. */
    public function configure(bool $available = true, string $mode = 'normal'): void
    {
        $this->disk->put('runtime.json', json_encode([
            'ffmpeg' => config('laravel-ffmpeg.ffmpeg.binaries'),
            'ffprobe' => config('laravel-ffmpeg.ffprobe.binaries'),
            'mode' => $mode,
        ], JSON_THROW_ON_ERROR));
        config()->set('censor', [
            'enabled' => true, 'python' => PHP_BINARY,
            'script' => base_path('tests/Support/Censor/censor-cli.php'),
            'model' => $this->disk->path($available ? 'runtime.json' : 'missing-runtime.json'),
        ]);
        app(ConfigServiceInterface::class)->set(CensorConfigEntry::ENABLED, true, 'censor', 'bool');
        app()->forgetInstance(VideoCensorInterface::class);
    }

    /** Return a real, decodable fixture. */
    public function fixture(): string
    {
        return file_get_contents(base_path('tests/Fixtures/Inbox/Videos/standalone.mp4'));
    }

    /** Decode both first frames, proving that processing changed the delivered image. */
    public function assertTransformed(string $source, string $target): void
    {
        Assert::assertGreaterThan(0, filesize($target));
        $decode = static function (string $path): string {
            $process = new Process([config('laravel-ffmpeg.ffmpeg.binaries'), '-v', 'error',
                '-threads',
                     '1',
                     '-i',
                     $path,
                     '-frames:v',
                     '1',
                     '-threads',
                     '1',
                     '-f',
                     'rawvideo',
                     '-pix_fmt',
                     'rgb24',
                     '-']);
            $process->mustRun();

            return $process->getOutput();
        };
        $original = $decode($source);
        $blurred = $decode($target);
        Assert::assertNotSame('', $blurred);
        Assert::assertSame(strlen($original), strlen($blurred));
        Assert::assertNotSame(hash('sha256', $original), hash('sha256', $blurred));
        Assert::assertFileDoesNotExist($target.'.processing.mp4');
        Assert::assertFileDoesNotExist($target.'.progress');
    }

    /** Verify a real timeout stopped a processing child and removed its working files. */
    public function assertStopped(string $target): void
    {
        $state = [];
        $deadline = microtime(true) + 5;
        do {
            if (is_file($target.'.state.json')) {
                $state = json_decode(file_get_contents($target.'.state.json'), true) ?? [];
            }
            if (($state['status'] ?? '') === 'stopped') {
                break;
            }
            usleep(10000);
        } while (microtime(true) < $deadline);
        Assert::assertSame('stopped', $state['status'] ?? null);
        Assert::assertGreaterThan(0, $state['frames'], json_encode($state, JSON_THROW_ON_ERROR));
        Assert::assertDirectoryDoesNotExist('/proc/'.$state['pid']);
        Assert::assertFileDoesNotExist($target.'.processing.mp4');
        Assert::assertFileDoesNotExist($target.'.progress');
        Assert::assertFileDoesNotExist($target);
    }

    /** Delete all concrete support files after the invocation has stopped. */
    public function cleanup(): void
    {
        $this->disk->deleteDirectory('');
    }
}
