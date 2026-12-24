<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard\Pages;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Filament\Standard\Pages\SubmissionStatistics;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class SubmissionStatisticsTest extends DatabaseTestCase
{
    private User $user;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 12:00:00');
        app()->setLocale('en');
        config()->set('auth.defaults.guard', GuardEnum::STANDARD->value);
        $this->user = User::factory()->withOwnTeam()->standard(GuardEnum::STANDARD)
            ->create(['onboarding_completed' => true, 'locale' => 'en']);
        $this->team = $this->app->make(TeamRepository::class)->getDefaultTeamForUser($this->user);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        Filament::setTenant($this->team, true);
        $this->actingAs($this->user, GuardEnum::STANDARD->value);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testShowsTheLastTwelveWeeksByDefault(): void
    {
        $video = Video::factory()->for($this->team, 'team')->withClips(1, $this->user)
            ->create(['created_at' => '2026-10-01 10:00:00']);
        Assignment::factory()->forVideo($video)->forChannel(Channel::factory()->create(['name' => 'Northern Roads']))
            ->create(['created_at' => '2026-12-01 10:00:00']);

        $this->get(SubmissionStatistics::getUrl(tenant: $this->team))->assertOk()
            ->assertSee('My statistics')
            ->assertSee('Per week')
            ->assertSee('from 21.09.2026')
            ->assertSee('Northern Roads')
            ->assertSee('A download does not mean that the video was published.');
    }

    public function testThePeriodNarrowsTheNumbersAndAnEmptyPeriodIsExplained(): void
    {
        Video::factory()->for($this->team, 'team')->withClips(1, $this->user)
            ->create(['created_at' => '2026-12-10 10:00:00']);

        Livewire::test(SubmissionStatistics::class)
            ->assertViewHas('statistics', fn ($statistics): bool => $statistics->totals['submitted'] === 1)
            ->set('period.until', '2026-12-01')
            ->assertViewHas('statistics', fn ($statistics): bool => $statistics->isEmpty())
            ->assertSee(__('statistics.empty'));
    }

    public function testDatesEnteredInReverseOrderStillSelectThePeriod(): void
    {
        Video::factory()->for($this->team, 'team')->withClips(1, $this->user)
            ->create(['created_at' => '2026-12-10 10:00:00']);

        Livewire::test(SubmissionStatistics::class)
            ->set('period.from', '2026-12-16')
            ->set('period.until', '2026-12-05')
            ->assertViewHas('statistics', fn ($statistics): bool => $statistics->totals['submitted'] === 1)
            ->assertSee(__('statistics.channels.none'));
    }
}
