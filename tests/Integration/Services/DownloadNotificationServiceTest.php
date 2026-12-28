<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Download;
use App\Models\User;
use App\Models\Video;
use App\Notifications\VideoDownloadedNotification;
use App\Repository\UserMailConfigRepository;
use App\Services\DownloadNotificationService;
use Illuminate\Support\Facades\Notification;
use Tests\DatabaseTestCase;

final class DownloadNotificationServiceTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-14 10:00:00');
        Notification::fake();
    }

    public function testSeveralDownloadsReachTheSubmitterInOneMessage(): void
    {
        $user = User::factory()->withOwnTeam()->create();
        $first = $this->downloadedVideo($user, 'wildwechsel.mp4', 'Straßenkanal');
        $this->downloadedVideo($user, 'unwetter.mp4', 'Wetterkanal');

        self::assertSame(1, $this->notifyPending());

        Notification::assertSentToTimes($user, VideoDownloadedNotification::class, 1);
        Notification::assertSentTo(
            $user,
            function (VideoDownloadedNotification $notification) use ($first): bool {
                self::assertSame(['wildwechsel.mp4', 'unwetter.mp4'], array_column($notification->downloads, 'title'));
                self::assertSame(['Straßenkanal', 'Wetterkanal'], array_column($notification->downloads, 'channel'));
                self::assertStringContainsString('/videos/' . $first->getKey(), $notification->downloads[0]->url);
                self::assertNotNull($notification->overviewUrl);

                return true;
            },
        );
    }

    public function testADownloadIsReportedOnlyOnce(): void
    {
        $user = User::factory()->withOwnTeam()->create();
        $video = $this->downloadedVideo($user, 'kreisel.mp4', 'Straßenkanal');
        $this->notifyPending();

        Download::factory()->forAssignment($video->assignments()->firstOrFail())->create();

        self::assertSame(0, $this->notifyPending());
        Notification::assertSentToTimes($user, VideoDownloadedNotification::class, 1);
        self::assertSame(0, Download::query()->whereNull('submitter_notified_at')->count());
    }

    public function testEachTeamMemberOnlyHearsAboutTheirOwnUploads(): void
    {
        $uploader = User::factory()->withOwnTeam()->create();
        $member = User::factory()->create();
        $uploader->teams()->firstOrFail()->users()->attach($member);
        $this->downloadedVideo($uploader, 'kreisel.mp4', 'Straßenkanal');

        $this->notifyPending();

        Notification::assertSentTo($uploader, VideoDownloadedNotification::class);
        Notification::assertNotSentTo($member, VideoDownloadedNotification::class);
    }

    public function testADeletedVideoIsReportedWithoutALink(): void
    {
        $user = User::factory()->create();
        $video = $this->downloadedVideo($user, 'geloescht.mp4', 'Straßenkanal');
        $video->delete();

        $this->notifyPending();

        Notification::assertSentTo(
            $user,
            static fn (VideoDownloadedNotification $notification): bool => $notification->downloads[0]->url === null,
        );
    }

    public function testMailsAreOptIn(): void
    {
        $user = User::factory()->create();
        $notification = new VideoDownloadedNotification([], null);

        self::assertSame(['database'], $notification->via($user));

        $this->app->make(UserMailConfigRepository::class)
            ->setChannelForUser($user, VideoDownloadedNotification::class, 'mail', true);

        self::assertSame(['mail', 'database'], $notification->via($user));
    }

    private function notifyPending(): int
    {
        return $this->app->make(DownloadNotificationService::class)->notifyPending();
    }

    private function downloadedVideo(User $user, string $name, string $channel): Video
    {
        $video = Video::factory()->withClips(2, $user)->create([
            'original_name' => $name,
            'team_id' => $user->teams()->first()?->getKey(),
        ]);
        $assignment = Assignment::factory()
            ->forVideo($video)
            ->forChannel(Channel::factory()->create(['name' => $channel]))
            ->create();
        Download::factory()->forAssignment($assignment)->create();

        return $video;
    }
}
