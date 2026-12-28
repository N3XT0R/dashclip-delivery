<?php

declare(strict_types=1);

namespace Tests\Integration\Notifications;

use App\DTO\Notification\DownloadedVideoDto;
use App\Models\User;
use App\Notifications\VideoDownloadedNotification;
use Tests\DatabaseTestCase;

final class VideoDownloadedNotificationTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->setLocale('en');
    }

    public function testASingleDownloadLinksToTheVideoHistory(): void
    {
        $data = new VideoDownloadedNotification([$this->download(1)], 'https://example.test/downloads')
            ->toDatabase(User::factory()->create());

        self::assertSame('filament', $data['format']);
        self::assertSame('Your video was downloaded', $data['title']);
        self::assertSame('clip-1.mp4 – Channel 1', $data['body']);
        self::assertSame('https://example.test/videos/1', $data['actions'][0]['url']);
    }

    public function testALongListIsCutAndLinksToTheOverview(): void
    {
        $data = new VideoDownloadedNotification(
            array_map($this->download(...), range(1, 7)),
            'https://example.test/downloads',
        )->toDatabase(User::factory()->create());

        self::assertSame('7 downloads of your videos', $data['title']);
        self::assertStringNotContainsString('clip-6.mp4', $data['body']);
        self::assertStringEndsWith('and 2 more downloads', $data['body']);
        self::assertSame('https://example.test/downloads', $data['actions'][0]['url']);
    }

    public function testFileNamesAreEscapedAndAMissingLinkLeavesOutTheButton(): void
    {
        $data = new VideoDownloadedNotification(
            [new DownloadedVideoDto('<b>x</b>.mp4', 'Channel', null)],
            null,
        )->toDatabase(User::factory()->create());

        self::assertStringContainsString('&lt;b&gt;x&lt;/b&gt;.mp4', $data['body']);
        self::assertSame([], $data['actions']);
    }

    public function testTheMailNamesEveryVideoAndLinksWherePossible(): void
    {
        $user = User::factory()->create(['name' => 'Dora']);
        $mail = new VideoDownloadedNotification(
            [$this->download(1), new DownloadedVideoDto('gone.mp4', 'Channel 2', null)],
            'https://example.test/downloads',
        )->toMail($user);

        $mail->assertTo($user->email);
        $mail->assertHasSubject('2 downloads of your videos');
        $mail->assertSeeInHtml('https://example.test/videos/1');
        $mail->assertSeeInHtml('gone.mp4');
        $mail->assertSeeInHtml('https://example.test/downloads');
    }

    private function download(int $number): DownloadedVideoDto
    {
        return new DownloadedVideoDto(
            "clip-{$number}.mp4",
            "Channel {$number}",
            "https://example.test/videos/{$number}",
        );
    }
}
