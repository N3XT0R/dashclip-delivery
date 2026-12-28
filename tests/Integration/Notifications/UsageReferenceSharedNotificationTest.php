<?php

declare(strict_types=1);

namespace Tests\Integration\Notifications;

use App\Models\User;
use App\Notifications\UsageReferenceSharedNotification;
use Tests\DatabaseTestCase;

final class UsageReferenceSharedNotificationTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->setLocale('en');
    }

    public function testThePortalNoticeNamesTheUsageAndEscapesIt(): void
    {
        $data = new UsageReferenceSharedNotification(
            'deer.mp4',
            'Roads',
            '<i>Episode 4</i>',
            'https://example.test/watch',
            'https://example.test/history',
        )->toDatabase(User::factory()->create());

        self::assertSame('filament', $data['format']);
        self::assertSame('"Roads" used "deer.mp4".<br>&lt;i&gt;Episode 4&lt;/i&gt;', $data['body']);
        self::assertSame('https://example.test/history', $data['actions'][0]['url']);
    }

    public function testWithoutReferenceAndHistoryOnlyTheMessageRemains(): void
    {
        $data = new UsageReferenceSharedNotification('deer.mp4', 'Roads', null, 'https://example.test/watch', null)
            ->toDatabase(User::factory()->create());

        self::assertSame('"Roads" used "deer.mp4".', $data['body']);
        self::assertSame([], $data['actions']);
    }

    public function testTheMailCarriesReferenceAndLink(): void
    {
        $user = User::factory()->create();
        $mail = new UsageReferenceSharedNotification(
            'deer.mp4',
            'Roads',
            'Episode 4',
            'https://example.test/watch',
            'https://example.test/history',
        )->toMail($user);

        $mail->assertTo($user->email);
        $mail->assertHasSubject('Your video was used');
        $mail->assertSeeInHtml('Episode 4');
        $mail->assertSeeInHtml('https://example.test/watch');
        $mail->assertSeeInHtml('https://example.test/history');
    }
}
