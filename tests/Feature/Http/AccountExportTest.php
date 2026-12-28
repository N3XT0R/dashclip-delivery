<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use App\Enum\Guard\GuardEnum;
use App\Enum\StatusEnum;
use App\Exceptions\Zip\ZipBuildException;
use App\Jobs\BuildAccountExportJob;
use App\Models\Activity;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\Download;
use App\Models\User;
use App\Models\Video;
use App\Notifications\AccountExportReadyNotification;
use App\Repository\TeamRepository;
use App\Services\Account\AccountExportFileService;
use App\Services\Account\AccountExportService;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\DatabaseTestCase;
use ZipArchive;

final class AccountExportTest extends DatabaseTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        $this->app->setLocale('en');
        $this->user = User::factory()->standard()->create(['name' => 'Jana', 'locale' => 'en']);
    }

    public function testTheLinkDeliversEverythingAboutTheUserAndNothingAboutOthers(): void
    {
        $video = $this->video('=HYPERLINK("x")', $this->user);
        $offer = Assignment::factory()->for($video)->for(Channel::factory()->create(['name' => 'Roads']))
            ->create(['status' => StatusEnum::PICKEDUP->value]);
        Download::factory()->for($offer)->create(['ip' => '203.0.113.7']);
        $this->video('Not mine', User::factory()->standard()->create());

        $files = $this->unzip($this->download($this->export())->assertOk()->streamedContent());

        $data = json_decode($files['account.json'], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame($this->user->email, $data['account']['email']);
        self::assertSame('owner', $data['teams'][0]['role']);
        self::assertCount(1, $data['videos']);
        self::assertSame('=HYPERLINK("x")', $data['videos'][0]['clips'][0]['description']);
        self::assertSame('Roads', $data['videos'][0]['offers'][0]['channel']);
        self::assertNotEmpty($data['videos'][0]['history']);
        self::assertStringContainsString("'=HYPERLINK", $files['videos.csv']);
        self::assertStringContainsString('Roads,picked_up', $files['offers.csv']);
        self::assertCount(2, explode("\n", trim($files['downloads.csv'])));
        self::assertStringNotContainsString('203.0.113.7', implode('', $files));
        self::assertStringNotContainsString('Not mine', implode('', $files));
        self::assertSame(1, Activity::query()->where('description', 'Data export created')->count());
    }

    public function testNobodyElseCanUseTheLinkAndItExpires(): void
    {
        $url = $this->export();

        $this->actingAs(User::factory()->standard()->create(), GuardEnum::STANDARD->value)->get($url)->assertForbidden();
        $this->actingAs($this->user, GuardEnum::STANDARD->value)->get($url . 'x')->assertForbidden();

        $this->travel(AccountExportFileService::LIFETIME_HOURS + 1)->hours();
        $this->actingAs($this->user, GuardEnum::STANDARD->value)->get($url)->assertForbidden();
        self::assertSame(1, $this->app->make(AccountExportFileService::class)->deleteExpired());
        self::assertSame([], Storage::disk('local')->allFiles('account-exports'));
    }

    public function testARemovedFileIsNotFound(): void
    {
        $url = $this->export();
        $this->app->make(AccountExportFileService::class)->deleteAllOf($this->user);

        $this->download($url)->assertNotFound();
    }

    public function testMailAndPortalNoticeCarryTheLink(): void
    {
        $notification = new AccountExportReadyNotification('https://example.test/export');

        self::assertFalse(AccountExportReadyNotification::isConfigurable());
        self::assertSame('https://example.test/export', $notification->toDatabase($this->user)['actions'][0]['url']);
        $mail = $notification->toMail($this->user);
        self::assertSame('Your data export is ready', $mail->envelope()->subject);
        self::assertStringContainsString('https://example.test/export', $mail->render());
    }

    public function testADeletedAccountIsNotExported(): void
    {
        $this->user->forceFill(['anonymized_at' => now()])->save();

        BuildAccountExportJob::dispatchSync($this->user);

        Notification::assertNothingSent();
        self::assertSame((string) $this->user->getKey(), new BuildAccountExportJob($this->user)->uniqueId());
    }

    public function testAnUnwritableTargetFailsLoudly(): void
    {
        Storage::disk('local')->put('account-exports/' . $this->user->getKey(), 'a file instead of a directory');

        $this->expectException(ZipBuildException::class);
        $this->app->make(AccountExportService::class)->build($this->user);
    }

    private function export(): string
    {
        $url = '';
        BuildAccountExportJob::dispatchSync($this->user);
        Notification::assertSentTo(
            $this->user,
            static function (AccountExportReadyNotification $notification) use (&$url): bool {
                $url = $notification->url;

                return true;
            },
        );

        return $url;
    }

    private function download(string $url): TestResponse
    {
        return $this->actingAs($this->user, GuardEnum::STANDARD->value)->get($url);
    }

    /**
     * @return array<string, string>
     */
    private function unzip(string $content): array
    {
        $path = tempnam(sys_get_temp_dir(), 'export');
        file_put_contents($path, $content);
        $zip = new ZipArchive();
        self::assertTrue($zip->open($path));
        $files = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $files[$zip->getNameIndex($index)] = (string) $zip->getFromIndex($index);
        }
        $zip->close();
        unlink($path);

        return $files;
    }

    private function video(string $note, User $user): Video
    {
        $video = Video::factory()->create([
            'team_id' => $this->app->make(TeamRepository::class)->getDefaultTeamForUser($user)->getKey(),
        ]);
        Clip::factory()->for($video)->create(['user_id' => $user->getKey(), 'note' => $note]);

        return $video;
    }
}
