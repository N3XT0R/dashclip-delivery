<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard\Resources\VideoResource\Pages;

use App\Constants\Config\UploadBatchConfigEntry;
use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Events\Video\VideoQueuedForIngest;
use App\Facades\Cfg;
use App\Filament\Standard\Resources\VideoResource;
use App\Filament\Standard\Resources\VideoResource\Pages\CreateVideos;
use App\Filament\Standard\Resources\VideoResource\Pages\ListVideos;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamRepository;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Tests\DatabaseTestCase;

final class CreateVideosTest extends DatabaseTestCase
{
    private const string LOG = "pts_time:12.0\nlavfi.scene_score=0.800000\n";

    private User $user;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->setLocale('en');
        Storage::fake('videos');
        Event::fake([VideoQueuedForIngest::class]);
        $this->fakeProcesses();

        $this->user = User::factory()->withOwnTeam()->admin(GuardEnum::STANDARD)->create();
        $this->team = $this->app->make(TeamRepository::class)->getDefaultTeamForUser($this->user);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        Filament::setTenant($this->team, true);
        $this->actingAs($this->user, GuardEnum::STANDARD->value);
        foreach (['ViewAny:Video', 'Create:Video'] as $permission) {
            Permission::findOrCreate($permission, GuardEnum::STANDARD->value);
        }
        $this->user->givePermissionTo(['ViewAny:Video', 'Create:Video']);
    }

    public function testSharedDetailsApplyUnlessAVideoHasItsOwn(): void
    {
        $shared = Channel::factory()->create(['name' => 'Shared']);
        $own = Channel::factory()->create(['name' => 'Own']);

        $this->page(['front' => 'front.mp4', 'rear' => 'rear.mp4'])
            ->assertSet('data.videos.front.end_sec', '00:40')
            ->set('data.common_role', 'F')
            ->set('data.common_preferred_channel_id', $shared->getKey())
            ->set('data.videos.front.note', 'A deer crosses.')
            ->set('data.videos.front.bundle_key', 'deer')
            ->set('data.videos.rear.bundle_key', 'deer')
            ->set('data.videos.rear.role', 'R')
            ->set('data.videos.rear.start_sec', '00:05')
            ->set('data.videos.rear.preferred_channel_id', $own->getKey())
            ->call('submit')
            ->assertHasNoErrors()
            ->assertNotified('2 videos submitted. You will get a message once they are processed.')
            ->assertRedirect(VideoResource::getUrl());

        $clips = Clip::query()->orderBy('id')->get();
        self::assertSame(
            [['F', 'Shared', 'deer', 'A deer crosses.', 0, 40], ['R', 'Own', 'deer', null, 5, 40]],
            $clips->map(static fn (Clip $clip): array => [
                $clip->role,
                $clip->preferred_channel,
                $clip->bundle_key,
                $clip->note,
                (int) $clip->start_sec,
                (int) $clip->end_sec,
            ])->all(),
        );
        self::assertSame([$this->team->getKey()], Video::query()->distinct()->pluck('team_id')->all());
        Event::assertDispatchedTimes(VideoQueuedForIngest::class, 2);
    }

    public function testRemovingAFileKeepsTheDetailsOfTheOthers(): void
    {
        $page = $this->page(['a' => 'a.mp4', 'b' => 'b.mp4'])->set('data.videos.b.note', 'Keep me');

        $page->set('data.files', ['b' => $page->instance()->data['files']['b']])
            ->assertSet('data.videos.b.note', 'Keep me')
            ->assertSet('data.videos.a', null);
    }

    public function testRangesAreCheckedPerVideo(): void
    {
        $this->page(['a' => 'a.mp4', 'b' => 'b.mp4'])
            ->set('data.videos.a.end_sec', '00:41')
            ->set('data.videos.b.start_sec', '00:20')
            ->set('data.videos.b.end_sec', '00:20')
            ->call('submit')
            ->assertHasFormErrors(['videos.a.end_sec', 'videos.b.end_sec']);

        self::assertSame(0, Video::query()->count());
    }

    public function testTheNumberOfVideosIsLimited(): void
    {
        Cfg::set(UploadBatchConfigEntry::MAX_FILES, 1, 'default', 'int');

        $this->page(['a' => 'a.mp4', 'b' => 'b.mp4'])
            ->assertSee('Up to 1 videos at once')
            ->call('submit')
            ->assertHasFormErrors(['files']);
        self::assertSame(0, Video::query()->count());
    }

    public function testTheTotalSizeIsLimited(): void
    {
        Cfg::set(UploadBatchConfigEntry::MAX_MEGABYTES, 1, 'default', 'int');

        $this->page(['a' => 'a.mp4', 'b' => 'b.mp4'], kilobytes: 600)
            ->call('submit')
            ->assertHasFormErrors(['files'])
            ->assertSee(__('upload_batch.files.too_large'));
        self::assertSame(0, Video::query()->count());
    }

    public function testAFailedVideoStaysInTheFormAndCanBeRepeated(): void
    {
        $fails = true;
        Video::creating(static function (Video $video) use (&$fails): void {
            if ($fails && $video->original_name === 'b.mp4') {
                throw new RuntimeException('database gone');
            }
        });

        $page = $this->page(['a' => 'a.mp4', 'b' => 'b.mp4'])
            ->call('submit')
            ->assertNotified('One video could not be submitted. It is still in the form, please try again.')
            ->assertNoRedirect()
            ->assertSet('data.videos.a', null);
        self::assertSame(['a.mp4'], Video::query()->pluck('original_name')->all());
        self::assertCount(1, Storage::disk('videos')->allFiles());

        $fails = false;
        $page->call('submit')->assertRedirect(VideoResource::getUrl());
        self::assertSame(['a.mp4', 'b.mp4'], Video::query()->orderBy('id')->pluck('original_name')->all());
    }

    public function testScenesAreSuggestedAndAppliedPerVideo(): void
    {
        $page = $this->page(['a' => 'a.mp4', 'b' => 'b.mp4'])
            ->call('suggestScenes', 'a')
            ->assertSet('scenes', ['a' => ['00:07-00:22' => '00:07 – 00:22']])
            ->callAction(
                TestAction::make('applyScene')->schemaComponent('videos.a.scenes', schema: 'form'),
                ['scene' => '00:07-00:22'],
            );
        $page->assertSet('data.videos.a.start_sec', '00:07')
            ->assertSet('data.videos.a.end_sec', '00:22')
            ->assertSet('data.videos.b.start_sec', '00:00');

        $this->fakeProcesses('no changes');
        $page->call('suggestScenes', 'b')->assertNotified(__('scene_suggestions.none'));
        $this->fakeProcesses(exitCode: 1);
        $page->call('suggestScenes', 'b')->assertNotified(__('scene_suggestions.failed'));
        $page->call('suggestScenes', 'unknown')->assertSet('scenes.unknown', null);
    }

    public function testAFileWithoutPreviewOrLengthNeedsAnEnd(): void
    {
        Process::fake(['*' => Process::result('{}')]);

        $this->page(['a' => 'a.bin'], 'application/octet-stream')
            ->assertDontSeeHtml('x-ref="preview"')
            ->call('submit')
            ->assertHasFormErrors(['videos.a.end_sec' => 'required']);
    }

    public function testTheListLeadsToThePageAndOthersAreKeptOut(): void
    {
        Livewire::test(ListVideos::class)
            ->assertActionHasUrl('upload_multiple', VideoResource::getUrl('create-multiple'));
        $this->get(VideoResource::getUrl('create-multiple'))->assertOk()->assertSee('Upload several videos');

        $this->user->syncPermissions([]);
        $this->user->syncRoles([]);
        Livewire::test(CreateVideos::class)->assertForbidden();
    }

    /**
     * @param array<string, string> $files name by key
     */
    private function page(array $files, string $type = 'video/mp4', int $kilobytes = 64): Testable
    {
        $page = Livewire::test(CreateVideos::class)->assertSuccessful();
        foreach ($files as $key => $name) {
            $page->set('data.files.' . $key, UploadedFile::fake()->create($name, $kilobytes, $type));
        }

        return $page;
    }

    private function fakeProcesses(string $log = self::LOG, int $exitCode = 0): void
    {
        Process::fake(static fn (PendingProcess $process) => str_contains(implode(' ', (array) $process->command), 'scene')
            ? Process::result(errorOutput: $log, exitCode: $exitCode)
            : Process::result('{"streams":[{"width":1920,"height":1080}],"format":{"duration":"40.4"}}'));
    }
}
