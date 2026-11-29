<?php

declare(strict_types=1);

namespace Tests\Integration\Filament\Admin\Resources;

use App\Constants\Config\CensorConfigEntry;
use App\Filament\Admin\Resources\Configs\Pages\ListConfigs;
use App\Models\Config\Category;
use App\Models\User;
use App\Services\Contracts\ConfigServiceInterface;
use Livewire\Livewire;
use Tests\DatabaseTestCase;
use Tests\Support\Censor\UsesCensorProcessTrait;

/**
 * The settings of the blurring say plainly when the server cannot act on them.
 */
final class CensorSetupWarningTest extends DatabaseTestCase
{
    use UsesCensorProcessTrait;

    private string $censorTab;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
        $this->censorTab = (string)Category::query()
            ->firstOrCreate(
                ['slug' => CensorConfigEntry::CATEGORY],
                ['name' => 'Kennzeichen-Verpixelung', 'is_visible' => true],
            )
            ->getAttribute('name');
    }

    public function testTheSettingsWarnWhereTheToolingIsMissing(): void
    {
        $this->configureCensorProcess(available: false);
        app(ConfigServiceInterface::class)
            ->set(CensorConfigEntry::ENABLED, true, CensorConfigEntry::CATEGORY, 'bool');

        Livewire::test(ListConfigs::class)
            ->set('activeTab', $this->censorTab)
            ->assertSee(__('configs.censor.not_installed'));
    }

    public function testTheSettingsSayWhenTheBlurringIsSwitchedOff(): void
    {
        $this->configureCensorProcess(available: false);
        app(ConfigServiceInterface::class)
            ->set(CensorConfigEntry::ENABLED, false, CensorConfigEntry::CATEGORY, 'bool');

        Livewire::test(ListConfigs::class)
            ->set('activeTab', $this->censorTab)
            ->assertSee(__('configs.censor.switched_off'));
    }

    public function testTheSettingsSayNothingWhereTheToolingIsThere(): void
    {
        $this->configureCensorProcess();

        Livewire::test(ListConfigs::class)
            ->set('activeTab', $this->censorTab)
            ->assertDontSee(__('configs.censor.not_installed'));
    }

    public function testOtherSettingsCarryNoSuchWarning(): void
    {
        $this->configureCensorProcess(available: false);
        $other = Category::query()->where('slug', '!=', CensorConfigEntry::CATEGORY)->value('name');

        Livewire::test(ListConfigs::class)
            ->set('activeTab', (string)$other)
            ->assertDontSee(__('configs.censor.not_installed'));
    }
}
