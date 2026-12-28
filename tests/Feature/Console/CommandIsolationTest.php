<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Console\Commands\AssignUploader;
use App\Enum\CommandExitCodeEnum;
use Illuminate\Console\CacheCommandMutex;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\DatabaseTestCase;

final class CommandIsolationTest extends DatabaseTestCase
{
    private const string ISOLATED = '--isolated=75';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-14 08:00:00');
    }

    public function testStartWhileTheCommandHoldsItsLockIsSkipped(): void
    {
        $this->holdLockOf(AssignUploader::class);

        $this->artisan('assign:uploader', ['--isolated' => CommandExitCodeEnum::ALREADY_RUNNING->value])
            ->expectsOutputToContain('already running')
            ->assertExitCode(CommandExitCodeEnum::ALREADY_RUNNING->value);
    }

    public function testLockOfAnAbortedRunExpiresSoTheNextStartRuns(): void
    {
        $this->holdLockOf(AssignUploader::class);
        $this->travel(61)->minutes();

        $this->artisan('assign:uploader', ['--isolated' => CommandExitCodeEnum::ALREADY_RUNNING->value])
            ->assertSuccessful();
    }

    public function testScheduleStartsEveryCommandThatChangesSharedDataIsolated(): void
    {
        $commands = collect($this->app->make(Schedule::class)->events())
            ->mapWithKeys(static fn (Event $event): array => [
                preg_replace("/^.*'artisan' /", '', (string) $event->command) => $event->command,
            ]);

        foreach ([
            'weekly:run', 'assign:expire', 'videos:mark-distributed', 'assign:uploader',
            'assign:videos-to-teams', 'mail:scan-replies', 'ingest:webdav', 'video-processing:requeue-stale-running',
            'notify:expiring-offers',
            'notify:video-downloads',
        ] as $name) {
            $scheduled = $commands->first(static fn (string $command): bool => str_contains($command, " {$name} "));
            self::assertNotNull($scheduled, $name);
            self::assertStringContainsString(self::ISOLATED, $scheduled, $name);
        }
    }

    /** @param class-string $command */
    private function holdLockOf(string $command): void
    {
        self::assertTrue($this->app->make(CacheCommandMutex::class)->create($this->app->make($command)));
    }
}
