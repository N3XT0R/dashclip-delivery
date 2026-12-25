<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Admin\Pages;

use App\Enum\PanelEnum;
use App\Enum\Video\VideoSimilarityStatusEnum;
use App\Filament\Admin\Pages\SimilarVideos;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoSimilarityMatch;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class SimilarVideosTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
        Filament::setCurrentPanel(PanelEnum::ADMIN->value);
    }

    public function testAdminSeesOpenMatchesAndRecordsTheDecision(): void
    {
        $admin = User::factory()->admin()->create();
        $open = VideoSimilarityMatch::factory()->create([
            'video_id' => Video::factory()->create(['original_name' => 'harbour-new.mp4']),
            'similar_video_id' => Video::factory()->create(['original_name' => 'harbour-old.mp4']),
            'score' => 0.93,
        ]);
        $reviewed = VideoSimilarityMatch::factory()->create(['status' => VideoSimilarityStatusEnum::DISMISSED]);
        $this->actingAs($admin);

        Livewire::test(SimilarVideos::class)
            ->assertOk()
            ->assertSee('harbour-new.mp4')
            ->assertSee('harbour-old.mp4')
            ->assertSee('93 %')
            ->assertCanSeeTableRecords([$open])
            ->assertCanNotSeeTableRecords([$reviewed])
            ->callTableAction('confirm', $open);

        $open->refresh();
        self::assertSame(VideoSimilarityStatusEnum::CONFIRMED, $open->status);
        self::assertTrue($open->reviewer->is($admin));
        self::assertNotNull($open->reviewed_at);
    }

    public function testDismissedMatchKeepsBothVideosAndCannotBeReviewedAgain(): void
    {
        $match = VideoSimilarityMatch::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(SimilarVideos::class)
            ->callTableAction('dismiss', $match)
            ->filterTable('status', VideoSimilarityStatusEnum::DISMISSED->value)
            ->assertCanSeeTableRecords([$match])
            ->assertTableActionHidden('confirm', $match);

        self::assertSame(VideoSimilarityStatusEnum::DISMISSED, $match->refresh()->status);
        self::assertNotNull($match->video);
        self::assertFalse($match->video->trashed());
        self::assertFalse($match->similarVideo->trashed());
    }

    public function testTrashedVideoIsShownWithoutLink(): void
    {
        $trashed = Video::factory()->create(['original_name' => 'gone.mp4']);
        $trashed->delete();
        VideoSimilarityMatch::factory()->create(['similar_video_id' => $trashed->getKey()]);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(SimilarVideos::class)
            ->assertSee('gone.mp4')
            ->assertDontSee('/videos/'.$trashed->getKey());
    }

    public function testRegularUsersCannotOpenThePage(): void
    {
        $this->actingAs(User::factory()->create());

        self::assertFalse(SimilarVideos::canAccess());
    }
}
