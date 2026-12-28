<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard\Resources\VideoResource\Pages;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Filament\Standard\Resources\VideoResource\Pages\CreateVideo;
use App\Models\User;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\DatabaseTestCase;

final class CreateVideoSceneSuggestionsTest extends DatabaseTestCase
{
    private const string LOG = "[Parsed_metadata_3 @ 0x1] frame:0 pts:52 pts_time:12.4\n"
        ."[Parsed_metadata_3 @ 0x1] lavfi.scene_score=0.41\n"
        ."[Parsed_metadata_3 @ 0x1] frame:1 pts:300 pts_time:62\n"
        ."[Parsed_metadata_3 @ 0x1] lavfi.scene_score=0.8\n";

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');

        $user = User::factory()->withOwnTeam()->admin(GuardEnum::STANDARD)->create();
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        Filament::setTenant(app(TeamRepository::class)->getDefaultTeamForUser($user), true);
        Filament::auth()->login($user);
        $this->actingAs($user, GuardEnum::STANDARD->value);

        foreach (['ViewAny:Video', 'Create:Video'] as $permission) {
            Permission::findOrCreate($permission, GuardEnum::STANDARD->value);
        }
        $user->givePermissionTo(['ViewAny:Video', 'Create:Video']);
    }

    public function testSuggestionsCanBePlayedAppliedAndDismissed(): void
    {
        Process::fake(['*' => Process::result(errorOutput: self::LOG)]);

        $component = $this->formWithUpload()
            ->call('suggestScenes')
            ->assertSet('sceneSuggestions', [
                ['start' => 57, 'end' => 72, 'score' => 0.8],
                ['start' => 7, 'end' => 23, 'score' => 0.41],
            ])
            ->assertSee('2 suggestion(s) around sudden changes in the picture')
            ->assertSee('00:57')
            ->assertSeeHtml('x-ref="scenePreview"')
            ->call('applySceneSuggestion', 1)
            ->assertSet('data.clip.start_sec', '00:07')
            ->assertSet('data.clip.end_sec', '00:23')
            ->call('dismissSceneSuggestion', 0)
            ->assertSet('sceneSuggestions', [['start' => 7, 'end' => 23, 'score' => 0.41]])
            ->call('applySceneSuggestion', 5)
            ->assertSet('data.clip.start_sec', '00:07');

        self::assertNotNull($component->get('sceneAnalysisMs'));
        Process::assertRanTimes(
            static fn (PendingProcess $process): bool => str_contains(implode(' ', $process->command), 'scene_score'),
            1,
        );
    }

    public function testSuggestionsWithoutPlayableUploadOfferNoPlayback(): void
    {
        Process::fake(['*' => Process::result(errorOutput: self::LOG)]);

        Livewire::test(CreateVideo::class)
            ->set('data.file.'.str()->uuid()->toString(), UploadedFile::fake()->create('clip.bin', 64, 'application/octet-stream'))
            ->set('data.clip.duration', 120)
            ->call('suggestScenes')
            ->assertSee('00:57')
            ->assertSee('Apply')
            ->assertDontSeeHtml('x-ref="scenePreview"');
    }

    public function testManualSelectionStaysWhenNothingIsFound(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'no changes')]);

        $this->formWithUpload()
            ->call('suggestScenes')
            ->assertSet('sceneSuggestions', [])
            ->assertSee('No noticeable scene found. Please set the clip range yourself.')
            ->assertSet('data.clip.start_sec', '00:00');
    }

    public function testFailedAnalysisLeavesTheManualSelection(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'moov atom not found', exitCode: 1)]);
        Log::spy();

        $this->formWithUpload()
            ->call('suggestScenes')
            ->assertSet('sceneSuggestions', [])
            ->assertSee('The video could not be analysed. Please set the clip range yourself.');

        Log::shouldHaveReceived('warning')->once();
    }

    public function testNothingIsAnalysedBeforeTheUploadIsComplete(): void
    {
        Process::fake();

        Livewire::test(CreateVideo::class)
            ->set('data.clip.duration', 120)
            ->call('suggestScenes')
            ->assertSee('Please wait until the upload is complete.');

        Process::assertNothingRan();
    }

    public function testFormatsSecondsAsMinutesAndSeconds(): void
    {
        self::assertSame('00:07', CreateVideo::formatSceneTime(7));
        self::assertSame('12:05', CreateVideo::formatSceneTime(725));
    }

    private function formWithUpload(): Testable
    {
        return Livewire::test(CreateVideo::class)
            ->set('data.file.'.str()->uuid()->toString(), UploadedFile::fake()->create('clip.mp4', 64, 'video/mp4'))
            ->set('data.clip.duration', 120)
            ->assertSee('Suggest scenes');
    }
}
