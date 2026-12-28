<?php

declare(strict_types=1);

namespace Tests\Integration\Services\Account;

use App\Enum\Guard\GuardEnum;
use App\Enum\MailDirection;
use App\Enum\PanelEnum;
use App\Enum\StatusEnum;
use App\Exceptions\Account\AccountDeletionNotAllowedException;
use App\Models\Activity;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\Download;
use App\Models\MailLog;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamRepository;
use App\Services\Account\AccountDeletionService;
use Filament\Actions\Exports\Models\Export;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\DatabaseTestCase;

final class AccountDeletionServiceTest extends DatabaseTestCase
{
    private AccountDeletionService $service;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->service = $this->app->make(AccountDeletionService::class);
        $this->user = User::factory()->standard()->create([
            'name' => 'Jana Muster',
            'submitted_name' => 'Jana M.',
            'email' => 'jana@example.test',
        ]);
    }

    public function testNothingInTheDatabasePointsToThePersonAfterwards(): void
    {
        $this->video();
        $this->user->update(['name' => 'Jana Neu']);
        $this->user->channels()->attach(Channel::factory()->create());
        $this->mail(['to' => 'jana@example.test']);
        $this->mail(['direction' => MailDirection::INBOUND, 'to' => 'info@example.test', 'meta' => [
            'headers' => 'From: jana@example.test',
        ]]);
        $foreignMail = $this->mail(['to' => 'other@example.test', 'subject' => 'Hello']);
        $export = Export::query()->forceCreate([
            'user_id' => $this->user->getKey(),
            'exporter' => 'offers',
            'file_disk' => 'local',
            'file_name' => 'export',
            'total_rows' => 0,
        ]);

        $this->service->delete($this->user);

        $user = $this->user->fresh();
        self::assertNotNull($user->anonymized_at);
        self::assertSame('deleted-' . $user->getKey() . '@deleted.invalid', $user->email);
        self::assertFalse($user->canAccessPanel(Filament::getPanel(PanelEnum::STANDARD->value)));
        self::assertSame(0, $user->channels()->count());
        self::assertModelMissing($export);
        self::assertSame('other@example.test', $foreignMail->refresh()->to);
        self::assertSame(1, Activity::query()->where('description', 'Account deleted')->count());
        foreach ($this->tables() as $table) {
            $content = DB::table($table)->get()->toJson(JSON_UNESCAPED_UNICODE);
            self::assertStringNotContainsStringIgnoringCase('jana', $content, $table);
        }
    }

    public function testVideosWithoutOffersAreDeletedAndDownloadedOnesStayTraceable(): void
    {
        $waiting = $this->video(['team_id' => null]);
        $downloaded = $this->video();
        $offer = Assignment::factory()->for($downloaded)->create(['status' => StatusEnum::PICKEDUP->value]);
        $download = Download::factory()->for($offer)->create();

        $this->service->delete($this->user);

        self::assertSoftDeleted($waiting);
        self::assertNull($waiting->refresh()->original_name);
        self::assertNull(Clip::withTrashed()->where('video_id', $waiting->getKey())->sole()->note);
        self::assertNotSoftDeleted($downloaded);
        self::assertModelExists($download);
        $clip = $downloaded->clips()->sole();
        self::assertNull($clip->user_id);
        self::assertNull($clip->submitted_by);
        self::assertSame('Near miss', $clip->note);
    }

    public function testAVideoWithAnOpenOfferIsDeletedOnceTheOfferEnded(): void
    {
        $video = $this->video();
        $offer = Assignment::factory()->for($video)->create([
            'status' => StatusEnum::NOTIFIED->value,
            'expires_at' => now()->addDays(3),
        ]);

        $this->service->delete($this->user);
        self::assertSame(0, $this->service->finishPending());
        self::assertNotSoftDeleted($video);

        $offer->update(['status' => StatusEnum::EXPIRED->value]);
        $this->artisan('accounts:finish-deletions')
            ->expectsOutput('Deleted 1 video(s) of removed accounts and 0 expired data export(s).')
            ->assertSuccessful();
        self::assertSoftDeleted($video);
        self::assertModelExists($offer);
    }

    public function testATeamWithOtherMembersMustBeHandedOverFirst(): void
    {
        $member = User::factory()->standard()->create();
        $team = $this->app->make(TeamRepository::class)->createTeamForOwner($this->user, 'Road crew');
        $team->users()->attach($member);
        $video = $this->video(['team_id' => $team->getKey()]);
        self::assertSame(['Road crew'], $this->service->blockingTeams($this->user));

        try {
            $this->service->delete($this->user);
            self::fail('The team still has another member.');
        } catch (AccountDeletionNotAllowedException $exception) {
            self::assertSame('account.delete.errors.teams', $exception->translationKey);
            self::assertNull($this->user->refresh()->anonymized_at);
        }

        $team->update(['owner_id' => $member->getKey()]);
        $this->service->delete($this->user);

        self::assertNotSoftDeleted($video);
        self::assertSame('Road crew', $team->refresh()->name);
        self::assertFalse($team->users()->whereKey($this->user->getKey())->exists());
    }

    public function testAnAccountWithoutAPersonalTeamCanBeDeletedToo(): void
    {
        Team::query()->where('owner_id', $this->user->getKey())->delete();

        $this->service->delete($this->user);

        self::assertNotNull($this->user->refresh()->anonymized_at);
    }

    public function testAdministratorsCannotDeleteThemselves(): void
    {
        $this->expectExceptionObject(new AccountDeletionNotAllowedException('account.delete.errors.administrator'));

        $this->service->delete(User::factory()->admin(GuardEnum::DEFAULT)->create());
    }

    /**
     * @return list<string>
     */
    private function tables(): array
    {
        return ['users', 'teams', 'clips', 'activity_log', 'mail_logs', 'notifications', 'webdav_accounts',
            'channel_applications', 'team_invitations', 'passkeys', 'oauth_access_tokens', 'exports', 'videos'];
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function mail(array $attributes): MailLog
    {
        return MailLog::query()->create([
            'direction' => MailDirection::OUTBOUND,
            'message_id' => fake()->uuid(),
            'subject' => 'Hello Jana',
            'meta' => ['content' => 'x'],
            ...$attributes,
        ])->refresh();
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function video(array $attributes = []): Video
    {
        $video = Video::factory()->create([
            'team_id' => $this->app->make(TeamRepository::class)->getDefaultTeamForUser($this->user)->getKey(),
            'original_name' => 'front.mp4',
            ...$attributes,
        ]);
        Clip::factory()->for($video)->create([
            'user_id' => $this->user->getKey(),
            'submitted_by' => 'Jana M.',
            'note' => 'Near miss',
        ]);

        return $video;
    }
}
