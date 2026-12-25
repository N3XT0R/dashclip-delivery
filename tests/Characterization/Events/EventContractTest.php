<?php

declare(strict_types=1);

namespace Tests\Characterization\Events;

use App\Events\ActionToken\ActionTokenConsumed;
use App\Events\Channel\ChannelVideoReceptionPaused;
use App\Events\Ingest\VideoCompleted;
use App\Events\Ingest\VideoFailed;
use App\Events\Video\VideoCreated;
use App\Models\ActionToken;
use App\Models\Channel;
use App\Models\User;
use App\Models\Video;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

/**
 * Characterization of the event classes before they share base classes (ADR 0023).
 */
final class EventContractTest extends DatabaseTestCase
{
    /**
     * @return array<string, array{class-string}>
     */
    public static function videoEvents(): array
    {
        return [
            'video completed' => [VideoCompleted::class],
            'video failed' => [VideoFailed::class],
            'video created' => [VideoCreated::class],
        ];
    }

    /**
     * @param class-string $eventClass
     */
    #[DataProvider('videoEvents')]
    public function testVideoEventCarriesVideoAndOptionalUserAndIsDispatchedSynchronously(string $eventClass): void
    {
        Event::fake([$eventClass]);
        $video = Video::factory()->create();
        $user = User::factory()->create();

        $eventClass::dispatch($video, $user);
        $withoutUser = new $eventClass($video);

        Event::assertDispatched($eventClass, fn (object $event): bool => $event->video->is($video)
            && $event->user->is($user));
        $this->assertNull($withoutUser->user);
        $this->assertNotInstanceOf(ShouldQueue::class, $withoutUser);
        $this->assertNotInstanceOf(ShouldDispatchAfterCommit::class, $withoutUser);
        $this->assertSame(
            [Dispatchable::class, InteractsWithSockets::class, SerializesModels::class],
            array_values(array_intersect(
                [Dispatchable::class, InteractsWithSockets::class, SerializesModels::class],
                class_uses_recursive($withoutUser)
            ))
        );
    }

    public function testActionTokenConsumedIsQueuedAfterCommitWithItsToken(): void
    {
        $token = ActionToken::factory()->create();

        $event = new ActionTokenConsumed($token);

        $this->assertTrue($event->token->is($token));
        $this->assertInstanceOf(ShouldQueue::class, $event);
        $this->assertInstanceOf(ShouldDispatchAfterCommit::class, $event);
        $this->assertContains(SerializesModels::class, class_uses_recursive($event));
        $this->assertContains(Dispatchable::class, class_uses_recursive($event));
    }

    public function testChannelVideoReceptionPausedIsQueuedAfterCommitWithItsChannel(): void
    {
        $channel = Channel::factory()->create();

        $event = new ChannelVideoReceptionPaused($channel);

        $this->assertTrue($event->channel->is($channel));
        $this->assertInstanceOf(ShouldQueue::class, $event);
        $this->assertInstanceOf(ShouldDispatchAfterCommit::class, $event);
        $this->assertContains(SerializesModels::class, class_uses_recursive($event));
        $this->assertContains(Dispatchable::class, class_uses_recursive($event));
    }
}
