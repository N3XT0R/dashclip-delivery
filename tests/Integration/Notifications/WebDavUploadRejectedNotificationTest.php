<?php

declare(strict_types=1);

namespace Tests\Integration\Notifications;

use App\DTO\Import\InfoCsvProblemDto;
use App\Mail\WebDavUploadRejectedMail;
use App\Models\User;
use App\Notifications\WebDavUploadRejectedNotification;
use App\Repository\UserMailConfigRepository;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;
use Tests\DatabaseTestCase;

final class WebDavUploadRejectedNotificationTest extends DatabaseTestCase
{
    public function testMailListsEveryProblemInTheUploadersLanguage(): void
    {
        $user = User::factory()->create(['name' => 'Kim', 'locale' => 'en']);
        app()->setLocale('en');
        $mail = new WebDavUploadRejectedMail($user, 'trip.zip', $this->problems());

        $html = $mail->render();

        self::assertSame('Your upload trip.zip was not taken over', $mail->envelope()->subject);
        self::assertStringContainsString('Hello Kim,', $html);
        self::assertStringContainsString(e('info.csv, line 3: The video "x.mp4" is not part of the ZIP archive.'), $html);
        self::assertStringContainsString('info.csv: The file is empty.', $html);
        self::assertStringContainsString(asset('downloads/info-example.csv'), $html);
    }

    public function testNotificationIsAlwaysMailedAndStoredForTheApp(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        app(UserMailConfigRepository::class)->setForUser($user, WebDavUploadRejectedNotification::class, false);
        $notification = new WebDavUploadRejectedNotification('trip.zip', $this->problems());

        $user->notify($notification);

        self::assertFalse(WebDavUploadRejectedNotification::isVisibleFor($user));
        self::assertContains('mail', $notification->via($user));
        self::assertTrue($notification->toMail($user)->hasTo($user->email));
        $stored = DatabaseNotification::query()->where('type', WebDavUploadRejectedNotification::class)->firstOrFail();
        self::assertSame('trip.zip', $stored->data['archive']);
        self::assertSame('video_missing', $stored->data['problems'][0]['reason']);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->getKey(),
            'type' => \Filament\Notifications\DatabaseNotification::class,
        ]);
    }

    /**
     * @return list<InfoCsvProblemDto>
     */
    private function problems(): array
    {
        return [
            new InfoCsvProblemDto('info.csv', 3, 'video_missing', ['filename' => 'x.mp4']),
            new InfoCsvProblemDto('info.csv', null, 'empty'),
        ];
    }
}
