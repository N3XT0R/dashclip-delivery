<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard\Resources\VideoResource\Pages;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Events\Video\VideoQueuedForIngest;
use App\Filament\Standard\Resources\VideoResource\Pages\CreateVideo;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\Team;
use App\Models\User;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Process;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\DatabaseTestCase;

final class CreateVideoTest extends DatabaseTestCase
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

        $this->grantVideoPermissions($this->user);
    }

    public function testCreateVideoPageIsAccessible(): void
    {
        Livewire::test(CreateVideo::class)
            ->assertStatus(200);
    }

    public function testUploadFormOffersTheTimelineNextToTheTimeFields(): void
    {
        Livewire::test(CreateVideo::class)
            ->assertSeeHtml('window.dashclipClipRange(')
            ->assertSee(__('filament.video_upload.form.timeline.label'))
            ->assertSee(__('filament.video_upload.form.timeline.start'))
            ->assertSee(__('filament.video_upload.form.timeline.end'))
            ->assertSee(__('filament.video_upload.form.fields.start_sec'));
    }

    public function testPreferredChannelSelectOffersChannelsThatAcceptVideos(): void
    {
        $active = Channel::factory()->create(['name' => 'Active Channel']);
        $paused = Channel::factory()->paused()->create(['name' => 'Paused Channel']);

        $options = $this->getPreferredChannelOptions();

        self::assertArrayHasKey($active->getKey(), $options);
        self::assertArrayNotHasKey($paused->getKey(), $options);
    }

    public function testPreferredChannelSelectIsLimitedToTheChannelsAssignedToTheTeam(): void
    {
        $assigned = Channel::factory()->create(['name' => 'Assigned Channel']);
        $foreign = Channel::factory()->create(['name' => 'Foreign Channel']);
        $this->tenant->assignedChannels()->attach($assigned->getKey(), ['quota' => 5]);

        $options = $this->getPreferredChannelOptions();

        self::assertArrayHasKey($assigned->getKey(), $options);
        self::assertArrayNotHasKey($foreign->getKey(), $options);
    }

    public function testPreferredChannelIsStoredOnTheCreatedClip(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        $channel = Channel::factory()->create(['name' => 'Wish Channel']);

        $this->createVideoThroughForm(['clip.preferred_channel_id' => (string)$channel->getKey()]);

        $clip = Clip::query()->latest('id')->firstOrFail();
        self::assertSame((int)$channel->getKey(), (int)$clip->getAttribute('preferred_channel_id'));
        self::assertSame('Wish Channel', $clip->getAttribute('preferred_channel'));
    }

    public function testUploadInAFamilyTeamBelongsToItAndCarriesItsSharedName(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        $family = app(TeamRepository::class)->createTeamForOwner(User::factory()->create(), 'Familie Müller');
        $family->forceFill(['display_name' => 'Die Müllers'])->save();
        $family->users()->attach($this->user);
        Filament::setTenant($family, true);

        $this->createVideoThroughForm();

        $clip = Clip::query()->latest('id')->firstOrFail();
        self::assertSame('Die Müllers', $clip->getAttribute('submitted_by'));
        self::assertSame($family->getKey(), (int) $clip->video->team_id);
    }

    public function testTeamTheUserNoLongerBelongsToIsNotUsedForUploads(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        Filament::setTenant(Team::factory()->create(), true);

        $this->createVideoThroughForm();

        self::assertSame($this->tenant->getKey(), (int) Clip::query()->latest('id')->firstOrFail()->video->team_id);
    }

    public function testUploadWithoutAPreferredChannelStoresNoPreference(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        Channel::factory()->create();

        $this->createVideoThroughForm();

        $clip = Clip::query()->latest('id')->firstOrFail();
        self::assertNull($clip->getAttribute('preferred_channel_id'));
        self::assertNull($clip->getAttribute('preferred_channel'));
    }

    public function testPreferredChannelOutOfReachIsDiscarded(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        $assigned = Channel::factory()->create(['name' => 'Assigned Channel']);
        $foreign = Channel::factory()->create(['name' => 'Foreign Channel']);
        $this->tenant->assignedChannels()->attach($assigned->getKey(), ['quota' => 5]);

        $this->createVideoThroughForm(
            ['clip.preferred_channel_id' => (string)$foreign->getKey()],
            assertNoFormErrors: false,
        );

        $this->assertDatabaseMissing(Clip::class, ['preferred_channel_id' => $foreign->getKey()]);
    }

    public function testNavigationNamesTheUploadPage(): void
    {
        app()->setLocale('en');

        $this->assertSame(__('filament.video_upload.navigation_group'), CreateVideo::getNavigationGroup());
        $this->assertSame(__('filament.video_upload.navigation_label'), CreateVideo::getNavigationLabel());
    }

    public function testKnownDurationPresetsTheEndOfTheClip(): void
    {
        Livewire::test(CreateVideo::class)
            ->set('data.clip.end_sec', null)
            ->set('data.clip.duration', 95)
            ->assertSet('data.clip.end_sec', '01:35');
    }

    public function testHydratedEndFallsBackToTheDuration(): void
    {
        $component = Livewire::test(CreateVideo::class);
        $component->instance()->form->fill(['clip' => ['duration' => 75]]);

        $this->assertSame('01:15', $component->instance()->data['clip']['end_sec']);
    }

    public function testClipEndMustComeAfterItsStart(): void
    {
        $file = UploadedFile::fake()->create('clip.mp4', 64, 'video/mp4');

        Livewire::test(CreateVideo::class)
            ->set('data.file.' . str()->uuid()->toString(), $file)
            ->fillForm([
                'clip.duration' => 60,
                'clip.start_sec' => '00:40',
                'clip.end_sec' => '00:35',
            ])
            ->call('create')
            ->assertHasFormErrors(['clip.start_sec', 'clip.end_sec']);
    }

    public function testClipEndMustLieInsideTheVideo(): void
    {
        $file = UploadedFile::fake()->create('clip.mp4', 64, 'video/mp4');

        Livewire::test(CreateVideo::class)
            ->set('data.file.' . str()->uuid()->toString(), $file)
            ->fillForm([
                'clip.duration' => 30,
                'clip.start_sec' => '00:10',
                'clip.end_sec' => '00:45',
            ])
            ->call('create')
            ->assertHasFormErrors(['clip.end_sec'])
            ->assertHasNoFormErrors(['clip.start_sec']);
    }

    public function testPlainSecondsAreAcceptedAsClipEnd(): void
    {
        Event::fake([VideoQueuedForIngest::class]);
        $this->createVideoThroughForm(['clip.end_sec' => '20']);

        $this->assertDatabaseHas(Clip::class, ['start_sec' => 0, 'end_sec' => 20]);
    }

    public function testFactsAndHintsAppearAndNeverBlockTheUpload(): void
    {
        app()->setLocale('en');
        Event::fake([VideoQueuedForIngest::class]);
        Process::fake(['*' => Process::result(
            '{"streams":[{"width":640,"height":480,"avg_frame_rate":"30/1"}]}'
        )]);
        $file = UploadedFile::fake()->create('clip.mp4', 64, 'video/mp4');

        Livewire::test(CreateVideo::class)
            ->assertDontSee('How to improve your chances')
            ->set('data.file.' . str()->uuid()->toString(), $file)
            ->fillForm(['clip.duration' => 300, 'clip.start_sec' => '00:00', 'clip.end_sec' => '05:00'])
            ->assertSee(['640 × 480', '30 frames per second', 'How to improve your chances'])
            ->assertSee(['Your video is longer than 3 minutes', 'only 480 lines', 'Your note is empty'])
            ->fillForm(['clip.start_sec' => '01:00', 'clip.note' => 'A deer crosses the road.'])
            ->assertDontSee(['Your video is longer than', 'Your note is empty'])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    /**
     * @param array<string, mixed> $formData
     * @param bool $assertNoFormErrors
     * @return void
     */
    private function createVideoThroughForm(array $formData = [], bool $assertNoFormErrors = true): void
    {
        $file = UploadedFile::fake()->create('clip.mp4', 64, 'video/mp4');

        $component = Livewire::test(CreateVideo::class)
            ->set('data.file.' . str()->uuid()->toString(), $file)
            ->fillForm(array_merge([
                'clip.duration' => 30,
                'clip.start_sec' => '00:00',
                'clip.end_sec' => '00:30',
            ], $formData))
            ->call('create');

        if ($assertNoFormErrors) {
            $component->assertHasNoFormErrors();
        }
    }

    /**
     * @return array<int, string>
     */
    private function getPreferredChannelOptions(): array
    {
        return Livewire::test(CreateVideo::class)
            ->instance()
            ->getSchema('form')
            ->getComponent('clip.preferred_channel_id')
            ->getOptions();
    }

    private function grantVideoPermissions(User $user): void
    {
        $permissions = [
            'ViewAny:Video',
            'Create:Video',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, GuardEnum::STANDARD->value);
        }

        $user->givePermissionTo($permissions);
    }
}
