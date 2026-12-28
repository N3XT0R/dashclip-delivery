<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\Assignment;
use App\Models\Download;
use App\Models\User;
use App\Models\Video;
use App\Notifications\VideoDownloadedNotification;
use Illuminate\Support\Facades\Notification;
use Tests\DatabaseTestCase;

final class NotifyVideoDownloadsCommandTest extends DatabaseTestCase
{
    public function testReportsHowManySubmittersWereNotified(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $video = Video::factory()->withClips(1, $user)->create();
        Download::factory()->forAssignment(Assignment::factory()->forVideo($video)->create())->create();

        $this->artisan('notify:video-downloads')
            ->expectsOutputToContain('Submitters notified: 1')
            ->assertSuccessful();

        Notification::assertSentTo($user, VideoDownloadedNotification::class);
    }
}
