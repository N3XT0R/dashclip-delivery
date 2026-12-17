<?php

declare(strict_types=1);

namespace Tests\Characterization\Http\Controllers;

use App\Enum\Guard\GuardEnum;
use App\Filament\Standard\Exports\OfferExporter;
use App\Models\Assignment;
use App\Models\User;
use App\Services\OfferExportFileService;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\DatabaseTestCase;

/** Pins the expired-download boundary before changing the version service contract. */
final class StaleOfferExportDownloadTest extends DatabaseTestCase
{
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->owner = User::factory()->standard()->create();
    }

    private function export(array $attributes = []): Export
    {
        $export = new Export();
        $export->forceFill([
            'exporter' => OfferExporter::class,
            'file_disk' => 'local',
            'file_name' => 'videos_test',
            'total_rows' => 2,
            'processed_rows' => 2,
            'successful_rows' => 1,
            'completed_at' => now(),
            ...$attributes,
        ]);
        $export->user()->associate($this->owner);
        $export->save();

        return $export;
    }

    private function url(Export $export): string
    {
        return URL::signedRoute(
            'offers.exports.download',
            ['exportId' => $export->getKey(),
             'authGuard' => GuardEnum::STANDARD->value],
            absolute: false
        );
    }

    public function testStaleArchiveExplainsExpiryWithoutRecordingADownload(): void
    {
        $offer = Assignment::factory()->create(['status' => 'notified']);
        $export = $this->export();
        $files = $this->app->make(OfferExportFileService::class);
        Storage::disk('local')->put($files->zipPath($export), 'old-archive');
        $files->writePackedIds($export, [$offer->getKey()]);
        $this->app->make(\App\Services\OfferExportVersionService::class)->capture($export, collect([$offer]));
        $offer->video->increment('delivery_revision');

        $this->actingAs($this->owner, GuardEnum::STANDARD->value)->get($this->url($export))
            ->assertStatus(410)
            ->assertViewIs('offers.export-expired')
            ->assertSee(__('my_offers.export.gone.title'))
            ->assertSee(__('my_offers.export.gone.body'));

        $this->assertSame('notified', $offer->fresh()->status);
        $this->assertDatabaseMissing('downloads', ['assignment_id' => $offer->getKey()]);
        $this->assertSame('old-archive', Storage::disk('local')->get($files->zipPath($export)));
    }
}
