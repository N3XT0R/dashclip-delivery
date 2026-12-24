<?php

declare(strict_types=1);

namespace Tests\Unit\Providers;

use App\Events\ActionToken\ActionTokenConsumed;
use App\Events\Channel\ChannelVideoReceptionPaused;
use App\Listeners\Channel\HandleChannelReceptionReactivation;
use App\Listeners\RecordUserLastLoginListener;
use App\Listeners\SendChannelVideoReceptionPausedMail;
use App\Listeners\WebDav\ZipUploadedListener;
use Illuminate\Auth\Events\Login;
use N3XT0R\LaravelWebdavServer\Events\WebDav\FileCreatedEvent;
use N3XT0R\LaravelWebdavServer\Events\WebDav\FileUpdatedEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Every application listener reacts once per event, so mails and imports are not triggered twice.
 */
final class EventListenerRegistrationTest extends TestCase
{
    /**
     * @return array<string, array{class-string, class-string}>
     */
    public static function listenerProvider(): array
    {
        return [
            'zip created' => [FileCreatedEvent::class, ZipUploadedListener::class],
            'zip updated' => [FileUpdatedEvent::class, ZipUploadedListener::class],
            'token consumed' => [ActionTokenConsumed::class, HandleChannelReceptionReactivation::class],
            'reception paused' => [ChannelVideoReceptionPaused::class, SendChannelVideoReceptionPausedMail::class],
            'last login' => [Login::class, RecordUserLastLoginListener::class],
        ];
    }

    /**
     * @param class-string $event
     * @param class-string $listener
     */
    #[DataProvider('listenerProvider')]
    public function testListenerIsRegisteredExactlyOnce(string $event, string $listener): void
    {
        $registrations = collect($this->app->make('events')->getRawListeners()[$event] ?? [])
            ->filter(static fn (mixed $registered): bool => is_string($registered)
                && preg_replace('/@handle$/', '', $registered) === $listener);

        self::assertCount(1, $registrations);
    }
}
