<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard\Resources;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Enum\ProcessingStatusEnum;
use App\Enum\StatusEnum;
use App\Filament\Standard\Resources\VideoResource\Pages\ListVideos;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\DatabaseTestCase;

final class VideoResourceTest extends DatabaseTestCase
{
    private User $user;

    private Team $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()
            ->withOwnTeam()
            ->admin(GuardEnum::STANDARD)
            ->create();

        $this->tenant = app(TeamRepository::class)->getDefaultTeamForUser($this->user);

        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        Filament::setTenant($this->tenant, true);
        Filament::auth()->login($this->user);
        $this->actingAs($this->user, GuardEnum::STANDARD->value);
        $this->grantVideoPermissions();
    }

    public function testTheListShowsTheWishedChannelOfAVideo(): void
    {
        $channel = Channel::factory()->create(['name' => 'Wunschkanal Einsender']);
        $video = Video::factory()->for($this->tenant, 'team')->withClips(1, $this->user)->create();
        $video->clips()->first()->update(['preferred_channel_id' => $channel->getKey()]);

        Livewire::test(ListVideos::class)
            ->assertCanSeeTableRecords([$video])
            ->assertSee('Wunschkanal Einsender');
    }

    public function testDeleteActionSoftDeletesTheVideoAndKeepsItsFile(): void
    {
        Storage::fake('local');
        $video = Video::factory()->for($this->tenant, 'team')->withClips(1, $this->user)->create();
        Storage::disk('local')->put($video->path, 'video-bytes');

        Livewire::test(ListVideos::class)
            ->callTableAction('delete', $video)
            ->assertHasNoTableActionErrors();

        $this->assertSoftDeleted('videos', ['id' => $video->getKey()]);
        Storage::disk('local')->assertExists($video->path);
    }

    public function testDeleteIsRefusedWhenAnOfferAppearedWhileTheDialogWasOpen(): void
    {
        $video = Video::factory()->for($this->tenant, 'team')->withClips(1, $this->user)->create();

        $component = Livewire::test(ListVideos::class)->mountTableAction('delete', $video);
        Assignment::factory()->forVideo($video)->create([
            'status' => StatusEnum::QUEUED->value,
            'expires_at' => now()->addWeek(),
        ]);
        $component->callMountedTableAction();

        $this->assertDatabaseHas('videos', ['id' => $video->getKey(), 'deleted_at' => null]);
    }

    public function testListVideosShowsOnlyAuthenticatedUsersRecords(): void
    {
        $ownVideo = Video::factory()
            ->for($this->tenant, 'team')
            ->withClips(1, $this->user)
            ->create(['original_name' => 'My Clip.mp4']);

        $otherVideo = Video::factory()
            ->withClips(1)
            ->create(['original_name' => 'Other Clip.mp4']);

        Livewire::test(ListVideos::class)
            ->assertStatus(200)
            ->assertCanSeeTableRecords([$ownVideo])
            ->assertCanNotSeeTableRecords([$otherVideo]);
    }

    public function testListVideosCanBeSearchedByTextFields(): void
    {
        $matchingVideo = Video::factory()
            ->for($this->tenant, 'team')
            ->withClips(1, $this->user)
            ->create(['original_name' => 'Quarterly Launch.mp4']);

        $otherVideo = Video::factory()
            ->for($this->tenant, 'team')
            ->withClips(1, $this->user)
            ->create(['original_name' => 'Unrelated Video.mp4']);

        $matchingVideo->clips()->firstOrFail()->update([
            'bundle_key' => 'summer-campaign',
            'role' => 'presenter',
        ]);

        Livewire::test(ListVideos::class)
            ->searchTable('Quarterly Launch')
            ->assertCanSeeTableRecords([$matchingVideo])
            ->assertCanNotSeeTableRecords([$otherVideo])
            ->searchTable('summer-campaign')
            ->assertCanSeeTableRecords([$matchingVideo])
            ->assertCanNotSeeTableRecords([$otherVideo])
            ->searchTable('presenter')
            ->assertCanSeeTableRecords([$matchingVideo])
            ->assertCanNotSeeTableRecords([$otherVideo]);
    }

    public function testAssignmentStateFilterKeepsOnlyActiveOffers(): void
    {
        $activeVideo = Video::factory()
            ->for($this->tenant, 'team')
            ->withClips(1, $this->user)
            ->create();

        $expiredVideo = Video::factory()
            ->for($this->tenant, 'team')
            ->withClips(1, $this->user)
            ->create();

        Assignment::factory()
            ->forVideo($activeVideo)
            ->withBatch()
            ->state(['status' => StatusEnum::QUEUED->value, 'expires_at' => now()->addDay()])
            ->create();

        Assignment::factory()
            ->forVideo($expiredVideo)
            ->withBatch()
            ->state(['status' => StatusEnum::EXPIRED->value, 'expires_at' => now()->subDay()])
            ->create();

        Livewire::test(ListVideos::class)
            ->set('tableFilters.assignment_state.value', 'active')
            ->assertCanSeeTableRecords([$activeVideo])
            ->assertCanNotSeeTableRecords([$expiredVideo]);
    }

    public function testListVideosShowsStatusAndAssignmentCounts(): void
    {
        $video = Video::factory()
            ->for($this->tenant, 'team')
            ->withClips(1, $this->user)
            ->create();

        Assignment::factory()
            ->forVideo($video)
            ->withBatch()
            ->state(['status' => StatusEnum::PICKEDUP->value])
            ->create();

        Assignment::factory()
            ->forVideo($video)
            ->withBatch()
            ->state(['status' => StatusEnum::EXPIRED->value])
            ->create();

        Livewire::test(ListVideos::class)
            ->assertStatus(200)
            ->assertTableColumnExists('status_label')
            ->assertTableColumnExists('available_assignments_count')
            ->assertTableColumnExists('expired_assignments_count')
            ->assertSeeText('Heruntergeladen');
    }

    public function testListVideosShowsExpiredQueuedAssignmentAsExpired(): void
    {
        $video = Video::factory()
            ->for($this->tenant, 'team')
            ->withClips(1, $this->user)
            ->create();

        Assignment::factory()
            ->forVideo($video)
            ->withBatch()
            ->state([
                'status' => StatusEnum::QUEUED->value,
                'expires_at' => now()->subDay(),
            ])
            ->create();

        Livewire::test(ListVideos::class)
            ->assertCanSeeTableRecords([$video])
            ->assertSeeText('Abgelaufen')
            ->assertDontSeeText('Alle verteilt');
    }

    public function testDeleteIsRefusedWhenAnOfferAppearsWhileTheVideoIsLockedForDeletion(): void
    {
        $video = Video::factory()->for($this->tenant, 'team')->withClips(1, $this->user)->create();
        $outerTransactionLevel = DB::transactionLevel();
        $offerCreated = false;
        Video::retrieved(static function (Video $retrieved) use ($video, $outerTransactionLevel, &$offerCreated): void {
            if ($offerCreated || !$retrieved->is($video) || DB::transactionLevel() <= $outerTransactionLevel) {
                return;
            }
            $offerCreated = true;
            Assignment::factory()->forVideo($video)->create([
                'status' => StatusEnum::QUEUED->value,
                'expires_at' => now()->addWeek(),
            ]);
        });

        Livewire::test(ListVideos::class)->callTableAction('delete', $video);

        self::assertTrue($offerCreated);
        $this->assertDatabaseHas('videos', ['id' => $video->getKey(), 'deleted_at' => null]);
    }

    public function testAssignmentStateFilterKeepsOnlyDownloadedOffers(): void
    {
        [$downloaded, $expired] = $this->videosWithOfferStates(StatusEnum::PICKEDUP, StatusEnum::EXPIRED);

        Livewire::test(ListVideos::class)
            ->set('tableFilters.assignment_state.value', 'downloaded')
            ->assertCanSeeTableRecords([$downloaded])
            ->assertCanNotSeeTableRecords([$expired]);
    }

    public function testAssignmentStateFilterKeepsOnlyExpiredOffers(): void
    {
        [$downloaded, $expired] = $this->videosWithOfferStates(StatusEnum::PICKEDUP, StatusEnum::EXPIRED);

        Livewire::test(ListVideos::class)
            ->set('tableFilters.assignment_state.value', 'expired')
            ->assertCanSeeTableRecords([$expired])
            ->assertCanNotSeeTableRecords([$downloaded]);
    }

    /**
     * @return list<Video> one video per given offer state, in the same order
     */
    private function videosWithOfferStates(StatusEnum ...$states): array
    {
        $videos = [];
        foreach ($states as $state) {
            $video = Video::factory()->for($this->tenant, 'team')->withClips(1, $this->user)->create();
            Assignment::factory()->forVideo($video)->withBatch()
                ->state(['status' => $state->value, 'expires_at' => now()->subDay()])->create();
            $videos[] = $video;
        }

        return $videos;
    }

    private function grantVideoPermissions(): void
    {
        $permissions = [
            'ViewAny:Video',
            'View:Video',
            'Create:Video',
            'Update:Video',
            'Delete:Video',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, GuardEnum::STANDARD->value);
        }

        $this->user->givePermissionTo($permissions);
    }

    public function testAVideoWhoseDistributionIsFinishedStaysVisibleWithItsState(): void
    {
        $finished = Video::factory()->for($this->tenant, 'team')->withClips(1, $this->user)
            ->create(['original_name' => 'Finished Clip.mp4']);
        $finished->delete();

        Livewire::test(ListVideos::class)
            ->assertStatus(200)
            ->assertCanSeeTableRecords([$finished])
            ->assertSee('Finished Clip.mp4')
            ->assertSee(__('status.distribution_status.finished'));
    }

    public function testAFinishedVideoOffersNoDeleteAction(): void
    {
        $finished = Video::factory()->for($this->tenant, 'team')->withClips(1, $this->user)->create();
        $finished->delete();

        Livewire::test(ListVideos::class)
            ->assertTableActionHidden('delete', $finished);
    }

    public function testAFinishedVideoCanBeResubmittedAfterSeeingWhy(): void
    {
        Channel::query()->delete();
        $downloader = Channel::factory()->create();
        Channel::factory()->create();
        $finished = $this->finishedVideoOfferedTo($downloader);

        Livewire::test(ListVideos::class)
            ->assertTableActionVisible('resubmit', $finished)
            ->mountTableAction('resubmit', $finished)
            ->assertMountedActionModalSee(__('video_resubmission.states.allowed', ['count' => 1]))
            ->callMountedTableAction()
            ->assertNotified(__('video_resubmission.done'));

        $this->assertFalse($finished->refresh()->trashed());
        $this->assertDatabaseHas('video_resubmissions', ['video_id' => $finished->getKey(), 'user_id' => $this->user->getKey()]);
    }

    public function testARefusedResubmissionSaysWhy(): void
    {
        Channel::query()->delete();
        $finished = $this->finishedVideoOfferedTo(Channel::factory()->create());

        Livewire::test(ListVideos::class)
            ->mountTableAction('resubmit', $finished)
            ->assertMountedActionModalSee(__('video_resubmission.states.no_channel_left'))
            ->callMountedTableAction()
            ->assertNotified(__('video_resubmission.failed'));

        $this->assertTrue($finished->refresh()->trashed());
    }

    public function testAVideoInDistributionOffersNoResubmission(): void
    {
        $video = Video::factory()->for($this->tenant, 'team')->withClips(1, $this->user)->create();

        Livewire::test(ListVideos::class)->assertTableActionHidden('resubmit', $video);
    }

    private function finishedVideoOfferedTo(Channel $channel): Video
    {
        $video = Video::factory()->for($this->tenant, 'team')->withClips(1, $this->user)
            ->create(['processing_status' => ProcessingStatusEnum::Completed]);
        Assignment::factory()->create([
            'video_id' => $video->getKey(),
            'channel_id' => $channel->getKey(),
            'status' => StatusEnum::PICKEDUP->value,
            'expires_at' => now()->subWeeks(5),
        ]);
        $video->delete();

        return $video;
    }
}
