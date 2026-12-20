<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Application\Video\SwitchDeliveredVersionUseCase;
use App\Enum\Video\DeliveredVersionEnum;
use App\Filament\Standard\Exports\OfferExporter;
use App\Exceptions\Zip\StaleOfferExportException;
use App\Models\Assignment;
use Closure;
use App\Models\User;
use App\Models\Video;
use App\Services\OfferExportVersionService;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Facades\Storage;
use Tests\DatabaseTestCase;

final class OfferExportVersionServiceTest extends DatabaseTestCase
{
    private function export(): Export
    {
        $export = new Export();
        $export->forceFill(['exporter' => OfferExporter::class, 'file_disk' => 'local', 'total_rows' => 1]);
        $export->user()->associate(User::factory()->standard()->create());
        $export->save();

        return $export;
    }

    public function testAnInFlightBuildCannotPublishAfterSwitchButUnrelatedArchivesRemainValid(): void
    {
        Storage::fake('local');
        $video = Video::factory()->create([
            'disk' => 'local', 'path' => 'blurred.mp4', 'source_path' => 'original.mp4',
            'delivered_version' => DeliveredVersionEnum::BLURRED,
        ]);
        $fixture = file_get_contents(base_path('tests/Fixtures/Inbox/Videos/standalone.mp4'));
        Storage::disk('local')->put($video->path, $fixture);
        Storage::disk('local')->put($video->source_path, $fixture);
        $offer = Assignment::factory()->forVideo($video)->create();
        $other = Assignment::factory()->create();
        $export = $this->export();
        $unaffected = $this->export();
        $versions = $this->app->make(OfferExportVersionService::class);
        $versions->capture($export, collect([$offer]));
        $versions->capture($unaffected, collect([$other]));
        self::assertTrue($versions->whileCurrent($export, fn () => true));

        $this->app->make(SwitchDeliveredVersionUseCase::class)->handle($video);

        $this->assertStale(fn () => $versions->whileCurrent($export, function (): never {
            self::fail('A stale build must never publish its archive.');
        }));
        self::assertTrue($versions->whileCurrent($unaffected, fn () => true));
        $fresh = $this->export();
        $versions->capture($fresh, collect([$offer]));
        self::assertSame('original.mp4', $offer->video->path);
        self::assertTrue($versions->whileCurrent($fresh, fn () => true));
    }

    public function testSkippedVideosDoNotInvalidateThePublishedArchive(): void
    {
        $packed = Assignment::factory()->create();
        $skipped = Assignment::factory()->create();
        $export = $this->export();
        $versions = $this->app->make(OfferExportVersionService::class);
        $versions->capture($export, collect([$packed, $skipped]));
        $skipped->video->increment('delivery_revision');

        self::assertTrue($versions->whileCurrent($export, fn () => true, [$packed->video_id]));
        self::assertTrue($versions->whileCurrent($export->refresh(), fn () => true));
        $this->assertStale(fn () => $versions->whileCurrent($export, fn () => true, [$skipped->video_id]));
    }

    public function testLegacyArchivesAndArchivesOfRemovedVideosAreRejected(): void
    {
        $versions = $this->app->make(OfferExportVersionService::class);
        $export = $this->export();
        $this->assertStale(fn () => $versions->whileCurrent($export, fn () => true));
        $offer = Assignment::factory()->create();
        $versions->capture($export, collect([$offer]));
        $offer->video->forceDelete();

        $this->assertStale(fn () => $versions->whileCurrent($export, fn () => true));
    }

    public function testCurrentActionCanReturnFalseWithoutExpiringTheArchive(): void
    {
        $export = $this->export();
        $versions = $this->app->make(OfferExportVersionService::class);
        $versions->capture($export, collect([Assignment::factory()->create()]));

        self::assertFalse($versions->whileCurrent($export, fn () => false));
    }

    public function testActionFailuresPropagateUnchanged(): void
    {
        $export = $this->export();
        $versions = $this->app->make(OfferExportVersionService::class);
        $versions->capture($export, collect([Assignment::factory()->create()]));
        $failure = new \LogicException('Action failure');

        try {
            $versions->whileCurrent($export, static fn () => throw $failure);
            self::fail('The action failure must propagate.');
        } catch (\LogicException $actual) {
            self::assertSame($failure, $actual);
        }
    }

    private function assertStale(Closure $action): void
    {
        try {
            $action();
            self::fail('A stale export must raise the specific domain exception.');
        } catch (StaleOfferExportException $exception) {
            self::assertSame(
                'The offer export no longer matches the current video revisions.',
                $exception->getMessage(),
            );
        }
    }
}
