<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard\Widgets;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Filament\Standard\Widgets\InfoCsvCheckWidget;
use App\Models\Clip;
use App\Models\User;
use App\Models\Video;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class InfoCsvCheckWidgetTest extends DatabaseTestCase
{
    private const string HEADER = "filename;start;end;note;bundle;role;submitted_by;preferred_channel\n";

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
        config()->set('auth.defaults.guard', GuardEnum::STANDARD->value);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        $this->actingAs(User::factory()->create(), GuardEnum::STANDARD->value);
    }

    public function testAValidFileIsConfirmedAndNothingIsImported(): void
    {
        $this->checkFile(self::HEADER."crossing.mp4;00:05;00:20;Red light;;;;\n")
            ->assertHasNoFormErrors()
            ->assertSet('problems', [])
            ->assertSee(__('webdav.csv_check.valid'))
            ->assertSee(__('webdav.csv_check.after_upload'));

        $this->assertSame(0, Video::query()->count());
        $this->assertSame(0, Clip::query()->count());
    }

    public function testProblemsAreListedWithLineAndHint(): void
    {
        $this->checkFile(self::HEADER."crossing.mp4;1:5;;;;;;\ncrossing.mp4;00:20;00:10;;;;;\n")
            ->assertSet('problems', [
                'info.csv, line 2: '.__('webdav.csv_errors.invalid_time', ['column' => 'start', 'value' => '1:5']),
                'info.csv, line 3: '.__('webdav.csv_errors.end_before_start', ['start' => '00:20', 'end' => '00:10']),
            ])
            ->assertSee('The CSV file has 2 problems:')
            ->assertSee(__('webdav.csv_check.after_upload'));
    }

    public function testAFileIsRequired(): void
    {
        Livewire::test(InfoCsvCheckWidget::class)
            ->call('check')
            ->assertHasFormErrors(['csv' => 'required'])
            ->assertSet('problems', null);
    }

    public function testAnotherFileClearsThePreviousResult(): void
    {
        $this->checkFile(self::HEADER)
            ->assertSet('problems', [])
            ->fillForm(['csv' => UploadedFile::fake()->createWithContent('other.csv', self::HEADER)])
            ->assertSet('problems', null)
            ->assertDontSee(__('webdav.csv_check.valid'));
    }

    private function checkFile(string $contents): Testable
    {
        return Livewire::test(InfoCsvCheckWidget::class)
            ->fillForm(['csv' => UploadedFile::fake()->createWithContent('info.csv', $contents)])
            ->call('check');
    }
}
