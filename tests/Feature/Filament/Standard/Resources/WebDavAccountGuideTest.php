<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard\Resources;

use App\Enum\Guard\GuardEnum;
use App\Models\User;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use N3XT0R\LaravelWebdavServerFilament\Resources\UserWebDavAccountResource;
use Tests\DatabaseTestCase;

final class WebDavAccountGuideTest extends DatabaseTestCase
{
    public function testAccountListExplainsTheUploadAndOffersTheGermanExampleCsv(): void
    {
        $this->login('de');

        $this->get(UserWebDavAccountResource::getUrl())->assertOk()
            ->assertSee('So lädst du Videos per WebDAV hoch')
            ->assertSee('preferred_channel')
            ->assertSee(asset('downloads/info-beispiel.csv'))
            ->assertSee('download="info-beispiel.csv"', false)
            ->assertSee('Beispiel-CSV herunterladen')
            ->assertSee('CSV-Datei vorab prüfen');
    }

    public function testAccountCreationOffersTheEnglishExampleCsv(): void
    {
        $this->login('en');

        $this->get(UserWebDavAccountResource::getUrl('create'))->assertOk()
            ->assertSee('How to upload videos via WebDAV')
            ->assertSee(asset('downloads/info-example.csv'))
            ->assertSee('download="info-example.csv"', false)
            ->assertSee('Download example CSV')
            ->assertDontSee('Check your CSV file first');
    }

    public function testExampleCsvFilesFollowTheImportColumnOrder(): void
    {
        foreach (['info-beispiel.csv', 'info-example.csv'] as $file) {
            $handle = fopen(public_path('downloads/'.$file), 'rb');
            $header = fgetcsv($handle, 0, ';');
            $firstRow = fgetcsv($handle, 0, ';');
            fclose($handle);

            $this->assertSame(
                ["\u{FEFF}filename", 'start', 'end', 'note', 'bundle', 'role', 'submitted_by', 'preferred_channel', 'categories'],
                $header
            );
            $this->assertCount(9, $firstRow);
        }
    }

    private function login(string $locale): void
    {
        $user = User::factory()->withOwnTeam()->admin(GuardEnum::STANDARD)
            ->create(['onboarding_completed' => true, 'locale' => $locale]);
        Filament::setCurrentPanel('standard');
        Filament::setTenant(app(TeamRepository::class)->getDefaultTeamForUser($user), true);
        $this->actingAs($user, GuardEnum::STANDARD->value);
    }
}
