<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Admin\Pages;

use App\Console\Commands\AssignDistribute;
use App\Enum\PanelEnum;
use App\Enum\ProcessingStatusEnum;
use App\Filament\Admin\Pages\DistributionSimulation;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\User;
use App\Models\Video;
use Filament\Facades\Filament;
use Illuminate\Console\CacheCommandMutex;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class DistributionSimulationTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
        Filament::setCurrentPanel(PanelEnum::ADMIN->value);
        Channel::query()->delete();
    }

    public function testShowsBothRunsSideBySide(): void
    {
        $channel = Channel::factory()->create(['name' => 'Harbour', 'weight' => 1, 'weekly_quota' => 1]);
        foreach (range(1, 2) as $ignored) {
            Clip::factory()->for(Video::factory()->create(['processing_status' => ProcessingStatusEnum::Completed]), 'video')->create();
        }
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(DistributionSimulation::class)
            ->assertOk()
            ->assertSet('quotas', [$channel->getKey() => 1])
            ->assertSee('Harbour')
            ->set('quotas.' . $channel->getKey(), '2')
            ->call('simulate')
            ->assertSet('comparison.channels.0', [
                'name' => 'Harbour',
                'quota' => 1,
                'scenario_quota' => 2,
                'current' => 1,
                'scenario' => 2,
            ])
            ->assertSet('comparison.totals.waiting', ['current' => 1, 'scenario' => 0])
            ->assertSee(__('distribution.simulation.outcomes.waiting'))
            ->assertSee(__('distribution.simulation.deviation'));

        self::assertSame(1, $channel->refresh()->weekly_quota);
    }

    public function testTellsWhenARealDistributionRuns(): void
    {
        Channel::factory()->create();
        $mutex = app(CacheCommandMutex::class);
        $command = app(AssignDistribute::class);
        $mutex->create($command);
        $this->actingAs(User::factory()->admin()->create());

        try {
            Livewire::test(DistributionSimulation::class)
                ->call('simulate')
                ->assertNotified(__('distribution.simulation.running'))
                ->assertSet('comparison', null);
        } finally {
            $mutex->forget($command);
        }
    }

    public function testSaysWhenNoChannelIsActive(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(DistributionSimulation::class)->assertSee(__('distribution.simulation.no_channels'));
    }

    public function testRegularUsersMayNotOpenIt(): void
    {
        $this->actingAs(User::factory()->standard()->create());

        Livewire::test(DistributionSimulation::class)->assertForbidden();
    }
}
