<?php

declare(strict_types=1);

namespace Tests\Unit\Listeners;

use App\Enum\CommandExitCodeEnum;
use Illuminate\Console\Command;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Tests\TestCase;

final class LogSkippedCommandRunListenerTest extends TestCase
{
    public function testSkippedRunIsLoggedWithItsCommandName(): void
    {
        Log::spy();

        $this->finish('ingest:webdav', CommandExitCodeEnum::ALREADY_RUNNING->value);

        Log::shouldHaveReceived('warning')
            ->once()
            ->with('Skipped a command run that is already running', ['command' => 'ingest:webdav']);
    }

    public function testCompletedRunIsNotLogged(): void
    {
        Log::spy();

        $this->finish('ingest:webdav', Command::SUCCESS);

        Log::shouldNotHaveReceived('warning');
    }

    private function finish(string $command, int $exitCode): void
    {
        $this->app->make('events')->dispatch(
            new CommandFinished($command, new ArrayInput([]), new NullOutput(), $exitCode),
        );
    }
}
