<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\DTO\FileInfoDto;
use App\Facades\DynamicStorage;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\EventCategory;
use App\Models\Video;
use App\Services\CsvService;
use Tests\DatabaseTestCase;

class CsvServiceTest extends DatabaseTestCase
{
    protected CsvService $csvService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->csvService = $this->app->make(CsvService::class);
    }


    public function testBuildInfoCsvGeneratesHeaderAndRowsForVideosWithAndWithoutClips(): void
    {
        // Arrange: shared finished assign batch + single channel (respecting unique (video, channel))
        $batch = Batch::factory()->type('assign')->finished()->create();
        $channel = Channel::factory()->create();

        // Video A: no clips, original_name fallback to basename(path), 10 MB (10.0)
        $videoA = Video::factory()->create([
            'hash' => 'hashA',
            'bytes' => 10 * 1024 * 1024,     // 10 MB
            'ext' => 'mp4',
            'path' => 'videos/clipA.mp4',
            'original_name' => null,
        ]);
        $assignmentA = Assignment::factory()
            ->for($batch, 'batch')->for($channel, 'channel')->for($videoA, 'video')
            ->create();

        // Video B: two clips, explicit original_name, 2 MB (2.0)
        $videoB = Video::factory()->create([
            'hash' => 'hashB',
            'bytes' => 2 * 1024 * 1024,      // 2 MB
            'ext' => 'mov',
            'path' => 'videos/clipB.mov',
            'original_name' => 'dashcam_B.mov',
        ]);
        // Two clips with times and metadata (mm:ss expected)
        Clip::factory()->forVideo($videoB)->range(5, 65)->state([
            'note' => 'first clip',
            'bundle_key' => 'bundle-123',
            'role' => 'editor',
            'submitted_by' => 'user@example.test',
        ])->create();

        Clip::factory()->forVideo($videoB)->range(75, 130)->state([
            'note' => 'second clip',
            'bundle_key' => 'bundle-456',
            'role' => 'review',
            'submitted_by' => 'user2@example.test',
        ])->create();

        $assignmentB = Assignment::factory()
            ->for($batch, 'batch')->for($channel, 'channel')->for($videoB, 'video')
            ->create();

        $items = collect([$assignmentA, $assignmentB]);

        // Act
        $csv = $this->csvService->buildInfoCsv($items);

        // Assert: BOM is present (UTF-8 with BOM)
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        // Strip BOM for parsing and split into lines
        $clean = ltrim($csv, "\xEF\xBB\xBF");
        $lines = array_values(array_filter(
            array_map(static fn ($l) => rtrim($l, "\r\n"), explode("\n", $clean)),
            fn ($l) => $l !== ''
        ));

        // Expect: header + 1 row for Video A + 2 rows for Video B = 4 lines total
        $this->assertCount(4, $lines);

        // Helper to parse a CSV line using semicolon delimiter
        $parse = static fn (string $line): array => str_getcsv($line, ';');

        // Header row
        $header = $parse($lines[0]);
        $this->assertSame(
            ['filename', 'hash', 'size_mb', 'start', 'end', 'note', 'bundle', 'role', 'submitted_by', 'preferred_channel', 'categories'],
            $header
        );

        // Row for Video A (no clips): start/end/note/bundle/role/submitted_by should be empty
        $rowA = $parse($lines[1]);
        $this->assertSame([
            'clipA.mp4',     // basename(path) because original_name is null
            'hashA',
            '10 MB',
            '',              // start
            '',              // end
            '',              // note
            '',              // bundle
            '',              // role
            '',              // submitted_by
            '',              // preferred_channel
            '',              // categories
        ], $rowA);

        // Rows for Video B (two clips)
        $rowB1 = $parse($lines[2]);
        $rowB2 = $parse($lines[3]);

        // First clip: 5..65s -> "00:05" .. "01:05"
        $this->assertSame([
            'dashcam_B.mov',
            'hashB',
            '2 MB',
            '00:05',
            '01:05',
            'first clip',
            'bundle-123',
            'editor',
            'user@example.test',
            '',              // preferred_channel
            '',              // categories
        ], $rowB1);

        // Second clip: 75..130s -> "01:15" .. "02:10"
        $this->assertSame([
            'dashcam_B.mov',
            'hashB',
            '2 MB',
            '01:15',
            '02:10',
            'second clip',
            'bundle-456',
            'review',
            'user2@example.test',
            '',              // preferred_channel
            '',              // categories
        ], $rowB2);
    }


    public function testListCsvFilesReturnsOneFileInCollection(): void
    {
        $disk = DynamicStorage::fromPath(base_path('tests/Fixtures/Inbox'));
        $collection = $this->csvService->listCsvFiles($disk, 'Videos');

        self::assertCount(1, $collection);

        $entry = $collection->first();

        self::assertInstanceOf(FileInfoDto::class, $entry);
        self::assertSame('Videos/notizen.csv', $entry->path);
        self::assertSame('notizen.csv', $entry->basename);
        self::assertSame('csv', $entry->extension);
        self::assertTrue($entry->isCsv());
    }


    public function testImportCsvForDiskReturnsCorrectImportResult(): void
    {
        $videos = [
            'example_R.mp4',
            'example_F.mp4',
            'standalone.mp4',
        ];
        foreach ($videos as $id => $videoName) {
            Video::factory()->create([
                'hash' => hash('sha256', 'video'.$id),
                'bytes' => 1024,
                'ext' => 'mp4',
                'path' => 'Videos/'.$videoName,
                'original_name' => $videoName,
            ]);
        }

        $disk = DynamicStorage::fromPath(base_path('tests/Fixtures/Inbox'));
        $importResult = $this->csvService->importCsvForDisk($disk, 'Videos');

        $resultArray = $importResult->toArray();
        $this->assertSame(3, $resultArray['stats']['created']);
        $this->assertCount(3, $resultArray['created_ids']);
    }


    public function testBuildInfoCsvIncludesPreferredChannelColumn(): void
    {
        $channel = Channel::factory()->create(['name' => 'Highway West']);
        $video = Video::factory()->create(['original_name' => 'v.mp4']);
        Clip::factory()->for($video)->create([
            'preferred_channel' => 'highway west',
            'preferred_channel_id' => $channel->getKey(),
        ]);

        $assignment = Assignment::factory()->forVideo($video)->forChannel($channel)->create();

        $csv = $this->csvService->buildInfoCsv(
            Assignment::query()->whereKey($assignment->getKey())->with('video.clips.preferredChannel')->get()
        );

        $lines = array_values(array_filter(explode("\n", trim($csv))));
        $this->assertStringContainsString('preferred_channel', $lines[0]);
        $this->assertStringContainsString('Highway West', $lines[1]);
    }

    public function testBuildInfoCsvNamesTheCategories(): void
    {
        $this->app->setLocale('de');
        $clip = Clip::factory()->create();
        $clip->categories()->attach(EventCategory::query()->whereIn('slug', ['wildlife', 'near-miss'])->pluck('id'));
        $assignment = Assignment::factory()->forVideo($clip->video)->create();

        $csv = $this->csvService->buildInfoCsv(collect([$assignment]));

        $this->assertStringEndsWith(';"Beinahe-Unfall, Wildwechsel"', trim($csv));
    }
}
