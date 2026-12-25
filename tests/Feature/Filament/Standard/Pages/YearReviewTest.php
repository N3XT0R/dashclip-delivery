<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard\Pages;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Filament\Standard\Pages\YearReview;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Download;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class YearReviewTest extends DatabaseTestCase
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

    public function testShowsTheCurrentYearAndSwitchesToAnEmptyOne(): void
    {
        $video = Video::factory()->for($this->team, 'team')->withClips(1, $this->user)
            ->create(['created_at' => '2026-03-02 10:00:00']);
        $offer = Assignment::factory()->forVideo($video)->forChannel(Channel::factory()->create(['name' => 'Northern Roads']))
            ->create(['created_at' => '2026-03-03 10:00:00']);
        Download::factory()->forAssignment($offer)->at(Carbon::parse('2026-03-04 10:00:00'))->create();
        Video::factory()->for($this->team, 'team')->withClips(1, $this->user)->create(['created_at' => '2025-02-01 10:00:00']);

        Livewire::test(YearReview::class)
            ->assertOk()
            ->assertSet('year', 2026)
            ->assertSee('My year 2026')
            ->assertSee(__('year_review.metrics.channels'))
            ->assertSee('Northern Roads')
            ->assertSee('March')
            ->assertSee(__('year_review.publications'))
            ->set('year', 2025)
            ->assertSee('My year 2025')
            ->assertDontSee('Northern Roads')
            ->set('year', 1999)
            ->assertSee('My year 2026');
    }

    public function testExplainsAYearWithoutData(): void
    {
        Livewire::test(YearReview::class)
            ->assertSee(__('year_review.empty', ['year' => 2026]))
            ->assertSee(__('year_review.counting'));
    }
}
