<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Admin\Pages;

use App\Enum\BatchTypeEnum;
use App\Enum\PanelEnum;
use App\Enum\ProcessingStatusEnum;
use App\Filament\Admin\Pages\DistributionAnalytics;
use App\Models\Batch;
use App\Models\Channel;
use App\Models\User;
use App\Models\Video;
use App\Services\AssignmentDistributor;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class DistributionAnalyticsTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(PanelEnum::ADMIN->value);
    }

    public function testTheReportRequiresBatchAccess(): void
    {
        $this->actingAs(User::factory()->standard()->create());
        Livewire::test(DistributionAnalytics::class)->assertForbidden();
    }

    public function testPeriodAndChannelFiltersKeepHistoricalValuesAndFlagMissingSnapshots(): void
    {
        $this->freezeSecond();
        $this->actingAs(User::factory()->admin()->create());
        self::assertSame(__('filament.admin.navigation.system'), DistributionAnalytics::getNavigationGroup());
        Channel::query()->delete();
        $active = Channel::factory()->withQuota(2)->create(['name' => 'Winter Lane']);
        Channel::factory()->paused()->create(['name' => 'Spring Lane']);
        Video::factory()->withClips()->create(['processing_status' => ProcessingStatusEnum::Completed]);
        $this->app->make(AssignmentDistributor::class)->distribute();
        $active->update(['name' => 'Autumn Lane', 'weekly_quota' => 42]);
        $this->travel(5)->weeks();

        $page = Livewire::test(DistributionAnalytics::class)
            ->assertSee(__('distribution.title'))
            ->assertSee(__('distribution.empty'))
            ->set('weeks', 8)
            ->assertSee('Winter Lane')
            ->assertDontSee('Autumn Lane')
            ->assertSee('50%')
            ->assertSee(__('distribution.paused'))
            ->set('channel', $active->getKey())
            ->assertDontSee(__('distribution.paused'))
            ->assertSee('50%');

        Batch::factory()->type(BatchTypeEnum::ASSIGN->value)->finished(['assigned' => 3])->create();
        $page->set('weeks', 4)
            ->assertSee(__('distribution.legacy'))
            ->assertDontSee('50%');
    }
}
