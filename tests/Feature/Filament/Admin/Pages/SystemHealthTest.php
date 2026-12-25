<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Admin\Pages;

use App\Enum\Health\ProcessHealthStatusEnum;
use App\Enum\PanelEnum;
use App\Filament\Admin\Pages\SystemHealth;
use App\Models\ScheduledTaskRun;
use App\Models\User;
use App\Models\Video;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class SystemHealthTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
        Filament::setCurrentPanel(PanelEnum::ADMIN->value);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testOnlyAdministratorsMayOpenIt(): void
    {
        $this->actingAs(User::factory()->standard()->create());

        Livewire::test(SystemHealth::class)->assertForbidden();
    }

    public function testShowsProcessesWithStateAndNextCheck(): void
    {
        Carbon::setTestNow('2026-12-16 12:20:00');
        ScheduledTaskRun::factory()->create([
            'task' => 'assign:expire',
            'last_succeeded_at' => '2026-12-14 08:00:00',
        ]);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(SystemHealth::class)
            ->assertOk()
            ->assertSee('System health')
            ->assertSee('assign:expire')
            ->assertSee(__('health.status.overdue'))
            ->assertSee('14.12.2026 08:00')
            ->assertSee(__('health.hints.overdue'))
            ->assertSee(__('health.queue.failed'));
    }

    public function testShowsTheStorageForecast(): void
    {
        Carbon::setTestNow('2026-12-16 12:00:00');
        Video::factory()->create(['disk' => 'archive', 'bytes' => 2048, 'created_at' => '2026-12-12 10:00:00']);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(SystemHealth::class)
            ->assertSee(__('health.forecast.heading'))
            ->assertSee('archive')
            ->assertSee(__('health.forecast.short_history', ['days' => 4]))
            ->assertSee('14.12.2026');
    }

    public function testTheForecastSaysWhenNoVideosAreStored(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(SystemHealth::class)->assertSee(__('health.forecast.empty'));
    }

    public function testStatesNameTheirBadgeColor(): void
    {
        self::assertSame(
            ['success', 'danger', 'warning', 'gray'],
            array_map(static fn (ProcessHealthStatusEnum $status): string => $status->color(), ProcessHealthStatusEnum::cases()),
        );
    }
}
