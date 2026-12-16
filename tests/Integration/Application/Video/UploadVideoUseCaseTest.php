<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Video;

use App\Application\Video\UploadVideoUseCase;
use App\Enum\Team\TeamSettingEnum;
use App\Events\Video\VideoQueuedForIngest;
use App\Models\User;
use App\Models\Video;
use App\Pipelines\Ingest\Context\IngestContext;
use App\Pipelines\Ingest\Step\CensorVideoStep;
use App\Repository\TeamRepository;
use App\Repository\TeamSettingRepository;
use App\Services\VideoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\DatabaseTestCase;

final class UploadVideoUseCaseTest extends DatabaseTestCase
{
    #[TestWith([true])]
    #[TestWith([false])]
    public function testAStaleWorkerCannotReplaceAnAlreadyPersistedWish(bool $requested): void
    {
        $user = User::factory()->withOwnTeam()->create();
        $team = $this->app->make(TeamRepository::class)->getDefaultTeamForUser($user);
        $settings = $this->app->make(TeamSettingRepository::class);
        $settings->set($team, TeamSettingEnum::CENSOR_LICENSE_PLATES, $requested);
        $video = Video::factory()->for($team, 'team')->create();
        $stale = $video->fresh();
        $requests = $this->app->make(\App\Services\Censor\CensorRequestService::class);
        self::assertSame($requested, $requests->forVideo($video));
        $settings->set($team, TeamSettingEnum::CENSOR_LICENSE_PLATES, !$requested);

        self::assertSame($requested, $requests->forVideo($stale));
        self::assertSame($requested, $video->refresh()->censor_requested);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testUploadPersistsTheWishBeforeQueueingAndLaterTeamChangesCannotReplaceIt(bool $requested): void
    {
        Storage::fake('videos');
        $user = User::factory()->withOwnTeam()->create();
        $team = $this->app->make(TeamRepository::class)->getDefaultTeamForUser($user);
        $settings = $this->app->make(TeamSettingRepository::class);
        $settings->set($team, TeamSettingEnum::CENSOR_LICENSE_PLATES, $requested);
        Event::fake([VideoQueuedForIngest::class]);

        $video = $this->app->make(UploadVideoUseCase::class)->handle(
            UploadedFile::fake()->create('clip.mp4'),
            0,
            1,
            $user
        );
        $settings->set($team, TeamSettingEnum::CENSOR_LICENSE_PLATES, !$requested);

        self::assertSame($requested, $video->refresh()->censor_requested);
        self::assertSame(
            $requested,
            $this->app->make(CensorVideoStep::class)->isApplicable(new IngestContext($video))
        );
        Event::assertDispatched(VideoQueuedForIngest::class);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testFolderImportDecidesOnceAtFirstTeamAssignment(bool $requested): void
    {
        $user = User::factory()->withOwnTeam()->create();
        $team = $this->app->make(TeamRepository::class)->getDefaultTeamForUser($user);
        $settings = $this->app->make(TeamSettingRepository::class);
        $settings->set($team, TeamSettingEnum::CENSOR_LICENSE_PLATES, $requested);
        $video = Video::factory()->create(['team_id' => null]);
        self::assertNull($video->censor_requested);
        $video->clips()->create(['user_id' => $user->getKey(), 'start_sec' => 0, 'end_sec' => 1]);

        $service = $this->app->make(VideoService::class);
        $stale = $video->fresh();
        $service->assignVideoToOwnTeam($video);
        $settings->set($team, TeamSettingEnum::CENSOR_LICENSE_PLATES, !$requested);
        $service->assignVideoToOwnTeam($stale);

        self::assertSame($requested, $video->refresh()->censor_requested);
    }
}
