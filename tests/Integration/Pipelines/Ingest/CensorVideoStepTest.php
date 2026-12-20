<?php

declare(strict_types=1);

namespace Tests\Integration\Pipelines\Ingest;

use App\Enum\Team\TeamSettingEnum;
use App\Exceptions\Censor\VideoCensorException;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Pipelines\Ingest\Context\IngestContext;
use App\Pipelines\Ingest\Step\CensorVideoStep;
use App\Repository\TeamSettingRepository;
use Illuminate\Support\Facades\Storage;
use Tests\DatabaseTestCase;
use Tests\Support\Censor\UsesCensorProcessTrait;

/**
 * Videos are only blurred after an explicit request; a requested video never falls back to its original.
 */
final class CensorVideoStepTest extends DatabaseTestCase
{
    use UsesCensorProcessTrait;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->configureCensorProcess();
    }

    public function testAVideoOfATeamThatSwitchedItOffIsLeftAlone(): void
    {
        $team = $this->team();
        app(TeamSettingRepository::class)->set($team, TeamSettingEnum::CENSOR_LICENSE_PLATES, false);
        $video = $this->video($team);

        $context = new IngestContext($video);

        self::assertFalse($this->step()->isApplicable($context));
        self::assertNull($video->refresh()->source_path);
    }

    public function testATeamThatNeverChoseRemainsOffWithAvailableRuntime(): void
    {
        $video = $this->video($this->team());

        self::assertFalse($this->step()->isApplicable(new IngestContext($video)));
    }

    public function testATeamThatNeverChoseIsNotHeldUpWhereBlurringIsMissing(): void
    {
        $video = $this->video($this->team());

        self::assertFalse($this->step(available: false)->isApplicable(new IngestContext($video)));
        self::assertFalse((bool)$video->refresh()->censor_requested);
    }

    public function testATeamThatAskedForItIsHeldUpWhereBlurringIsMissing(): void
    {
        $team = $this->team(wantsBlurring: true);
        $video = $this->video($team);

        self::assertTrue($this->step(available: false)->isApplicable(new IngestContext($video)));

        $this->expectException(VideoCensorException::class);
        $this->step(available: false)->handle(new IngestContext($video));
    }

    public function testAVideoOfATeamThatAskedIsBlurredAndKeepsItsOriginal(): void
    {
        $team = $this->team(wantsBlurring: true);
        $video = $this->video($team);
        $original = $video->path;

        $this->step()->handle(new IngestContext($video));

        $video->refresh();
        self::assertTrue($video->hasBlurredPlates());
        self::assertSame($original, $video->source_path);
        self::assertNotSame($original, $video->path);
        self::assertStringContainsString('_blurred', (string)$video->path);
        Storage::disk('local')->assertExists($video->source_path);
        Storage::disk('local')->assertExists($video->path);
        $this->censorProcess->assertTransformed(
            Storage::disk('local')->path($video->source_path),
            Storage::disk('local')->path($video->path)
        );
    }

    public function testTheWishIsDecidedOnceAndKeptOnTheVideo(): void
    {
        $team = $this->team(wantsBlurring: true);
        $video = $this->video($team);

        $this->step()->isApplicable(new IngestContext($video));

        self::assertTrue($video->refresh()->censor_requested);
    }

    public function testAVideoAlreadyBlurredIsNotBlurredAgain(): void
    {
        $team = $this->team(wantsBlurring: true);
        $video = $this->video($team);
        $video->update(['source_path' => 'videos/original.mp4', 'censor_requested' => true]);

        self::assertFalse($this->step()->isApplicable(new IngestContext($video)));
    }

    public function testAVideoIsNotHandedOnWhenTheBlurringFails(): void
    {
        $team = $this->team(wantsBlurring: true);
        $video = $this->video($team);

        Storage::disk('local')->put($video->path, substr($this->censorProcess->fixture(), 0, 16));

        $this->expectException(VideoCensorException::class);

        $this->step()->handle(new IngestContext($video));
    }

    public function testAVideoIsNotHandedOnWhenBlurringIsNotSetUp(): void
    {
        $team = $this->team(wantsBlurring: true);
        $video = $this->video($team);

        $this->expectException(VideoCensorException::class);

        $this->step(available: false)->handle(new IngestContext($video));
    }

    public function testInvalidAndDuplicateVideosAreNeverProcessed(): void
    {
        $video = $this->video($this->team(wantsBlurring: true));
        $step = $this->step();
        $invalid = new IngestContext($video, isInvalid: true);
        $duplicate = new IngestContext($video, isDuplicate: true);

        self::assertFalse($step->isApplicable($invalid));
        self::assertFalse($step->isApplicable($duplicate));
        self::assertSame($invalid, $step->handle($invalid));
        self::assertSame($duplicate, $step->handle($duplicate));
        self::assertSame('videos/clip.mp4', $video->refresh()->path);
        Storage::disk('local')->assertMissing($video->path.'.arguments.json');
    }

    public function testExtensionlessFilesKeepTheirOriginalAndReceiveABlurredCopy(): void
    {
        $video = $this->video($this->team(wantsBlurring: true));
        $video->update(['path' => 'videos/clip']);
        Storage::disk('local')->put('videos/clip', $this->censorProcess->fixture());

        $this->step()->handle(new IngestContext($video));

        self::assertSame('videos/clip_blurred', $video->refresh()->path);
        self::assertSame($this->censorProcess->fixture(), Storage::disk('local')->get($video->source_path));
    }

    private function step(bool $available = true): CensorVideoStep
    {
        if (!$available) {
            $this->configureCensorProcess(available: false);
        }

        return $this->app->make(CensorVideoStep::class);
    }

    private function team(bool $wantsBlurring = false): Team
    {
        $team = Team::factory()->forUser(User::factory()->create())->create();
        if ($wantsBlurring) {
            app(TeamSettingRepository::class)->set($team, TeamSettingEnum::CENSOR_LICENSE_PLATES, true);
        }

        return $team;
    }

    private function video(Team $team): Video
    {
        $video = Video::factory()->for($team, 'team')->create([
            'disk' => 'local',
            'path' => 'videos/clip.mp4',
        ]);
        Storage::disk('local')->put($video->path, $this->censorProcess->fixture());

        return $video;
    }
}
