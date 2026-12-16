<?php

declare(strict_types=1);

namespace Tests\Characterization\Jobs;

use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use App\Filament\Standard\Exports\OfferExporter;
use App\Jobs\BuildOfferExportZipJob;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\User;
use App\Models\Video;
use App\Services\OfferExportFileService;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\DatabaseTestCase;
use Tests\Support\FailureFilesystemAdapter;

/** Pins stale-build counters, publication and cleanup before changing the service contract. */
final class StaleOfferExportBuildTest extends DatabaseTestCase
{
    private string $root;

    private Channel $channel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = storage_path('framework/testing/offer-exports-'.Str::uuid());
        config()->set('filesystems.default', 'local');
        config()->set('filesystems.disks.local.root', $this->root);
        Storage::forgetDisk('local');
        $this->channel = Channel::factory()->create(['name' => 'Road Rave']);
    }

    protected function tearDown(): void
    {
        Storage::disk('local')->deleteDirectory('');
        parent::tearDown();
    }

    private function offer(string $name, bool $withFile = true, array $attributes = []): Assignment
    {
        $path = 'videos/'.Str::uuid().'.mp4';
        if ($withFile) {
            Storage::put($path, $name.'-content');
        }

        return Assignment::factory()->forChannel($this->channel)->forVideo(Video::factory()->create([
            'disk' => 'local', 'path' => $path, 'original_name' => $name, 'bytes' => 13,
        ]))->create(['status' => 'notified', ...$attributes]);
    }

    private function export(int $rows): Export
    {
        $export = new Export();
        $export->forceFill(['exporter' => OfferExporter::class, 'file_disk' => 'local', 'total_rows' => $rows]);
        $export->user()->associate(User::factory()->standard()->create());
        $export->save();
        $export->forceFill(['file_name' => 'videos_test'])->save();

        return $export;
    }

    /** @param list<Assignment> $offers */
    private function runJob(Export $export, array $offers): void
    {
        $job = new BuildOfferExportZipJob(
            export: $export,
            query: EloquentSerializeFacade::serialize(Assignment::query()),
            columnMap: ['id' => 'ID'],
            options: ['channel_id' => $this->channel->getKey()],
            records: $offers,
        );
        $this->app->call([$job, 'handle']);
        $export->refresh();
    }

    public function testABuildThatFinishesAfterAVersionChangeIsNeverPublished(): void
    {
        FailureFilesystemAdapter::register();
        config()->set('filesystems.disks.remote-source', ['driver' => 'failure-io', 'root' => $this->root.'/remote']);
        $offer = $this->offer('old.mp4');
        $offer->video->update(['disk' => 'remote-source']);
        Storage::disk('remote-source')->put($offer->video->path, 'old-file');
        Storage::disk('remote-source')->beforeRead = function () use ($offer): void {
            $offer->video->increment('delivery_revision');
        };
        $export = $this->export(1);

        $this->runJob($export, [$offer]);

        self::assertSame(1, $export->total_rows);
        self::assertSame(1, $export->processed_rows);
        self::assertSame(0, $export->successful_rows);
        self::assertSame('notified', $offer->fresh()->status);
        $this->assertDatabaseMissing('downloads', ['assignment_id' => $offer->getKey()]);
        self::assertSame([], $this->app->make(OfferExportFileService::class)->packedIds($export));
        self::assertFalse($this->app->make(OfferExportFileService::class)->hasZip($export));
        self::assertSame([], Storage::disk('local')->allFiles('offer-export-builds'));
    }

}
