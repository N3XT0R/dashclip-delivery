<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Models\Clip;
use App\Models\User;
use App\Models\Video;
use App\Services\InfoImporter;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\DatabaseTestCase;

class InfoImporterTest extends DatabaseTestCase
{
    protected InfoImporter $infoImporter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->infoImporter = app(InfoImporter::class);
    }

    /** Write a small CSV file with given rows; returns absolute path. */
    private function writeCsv(array $rows): string
    {
        $path = sys_get_temp_dir().'/info_import_'.bin2hex(random_bytes(4)).'.csv';
        $fh = fopen($path, 'wb');
        // Header line (ignored by importer except to advance the file pointer)
        fwrite($fh, "filename;start;end;note;bundle;role;submitted_by;preferred_channel\n");
        foreach ($rows as $row) {
            // Ensure 8 columns as expected by the importer
            $line = implode(';', array_pad($row, 8, ''))."\n";
            fwrite($fh, $line);
        }
        fclose($fh);
        return $path;
    }

    public function testImportStoresKnownCategoriesAndWarnsAboutUnknownOnes(): void
    {
        $video = Video::factory()->create(['original_name' => 'deer.mp4']);
        $row = ['deer.mp4', '0', '10', '', '', '', '', ''];
        $warnings = [];

        $created = $this->infoImporter->import($this->writeCsv([[...$row, 'Wildwechsel, Blumen']]), [], function (
            string $warning
        ) use (&$warnings): void {
            $warnings[] = $warning;
        });
        $unchanged = $this->infoImporter->import($this->writeCsv([$row, [...$row, 'wildlife']]));
        self::assertSame(['wildlife'], $video->shownCategories()->pluck('slug')->all());
        $updated = $this->infoImporter->import($this->writeCsv([[...$row, 'near-miss,accident']]));

        self::assertSame(["Kategorie 'Blumen' nicht gefunden für filename='deer.mp4'"], $warnings);
        self::assertSame(1, $created->toArray()['stats']['created']);
        self::assertSame(0, $unchanged->toArray()['stats']['updated']);
        self::assertSame(1, $updated->toArray()['stats']['updated']);
        self::assertSame(
            ['near-miss', 'accident'],
            $video->fresh()?->shownCategories()->pluck('slug')->all(),
        );
    }

    public function testImportCreatesClipsForExistingVideos(): void
    {
        // Arrange: two videos; importer matches by original_name == basename(filename)
        $v1 = Video::factory()->create(['original_name' => 'dashcam_A.mp4']);
        $v2 = Video::factory()->create(['original_name' => 'dashcam_B.mov']);

        $csv = $this->writeCsv([
            // filename, start,  end,   note,        bundle,   role,    submitted_by
            ['dashcam_A.mp4', '00:05', '01:05', 'clip A', 'bundle-1', 'editor', 'alice'],
            ['dashcam_B.mov', '75', '130', 'clip B', 'bundle-2', 'review', 'bob'],
        ]);

        // Act
        $result = $this->infoImporter->import($csv);

        // Assert counters
        $resultArray = $result->toArray();
        $this->assertContains(['created' => 2, 'updated' => 0, 'warnings' => 0], $resultArray);

        // Assert DB rows for A
        $this->assertDatabaseHas('clips', [
            'video_id' => $v1->id,
            'start_sec' => 5,
            'end_sec' => 65,
            'note' => 'clip A',
            'bundle_key' => 'bundle-1',
            'role' => 'editor',
            'submitted_by' => 'alice',
        ]);

        // Assert DB rows for B (seconds parsing)
        $this->assertDatabaseHas('clips', [
            'video_id' => $v2->id,
            'start_sec' => 75,
            'end_sec' => 130,
            'note' => 'clip B',
            'bundle_key' => 'bundle-2',
            'role' => 'review',
            'submitted_by' => 'bob',
        ]);

        @unlink($csv);
    }

    public function testImportUpdatesExistingClipAndAppliesDefaults(): void
    {
        // Existing video & clip (role/start/end all NULL to match empty role/start/end)
        $video = Video::factory()->create(['original_name' => 'update_me.mp4']);
        $clip = Clip::factory()->for($video)->create([
            'start_sec' => 60,
            'end_sec' => 120,
            'note' => 'old note',
            'bundle_key' => null,
            'role' => null,
            'submitted_by' => null,
        ]);

        $csv = $this->writeCsv([
            // Same start/end; empty bundle/submitter in CSV → defaults should be applied
            ['update_me.mp4', '01:00', '02:00', 'new note', '', '', ''],
        ]);

        // Act
        $result = $this->infoImporter->import($csv, [
            'default-bundle' => 'DEF-BUNDLE',
            'default-submitter' => 'system',
        ]);

        // Assert: one row updated, none created, no warnings
        $resultArray = $result->toArray();
        $this->assertContains(['created' => 0, 'updated' => 1, 'warnings' => 0], $resultArray);

        $this->assertDatabaseHas('clips', [
            'id' => $clip->id,
            'video_id' => $video->id,
            'start_sec' => 60,
            'end_sec' => 120,
            'note' => 'new note',
            'bundle_key' => 'DEF-BUNDLE',
            'role' => null,         // still null (CSV empty + no infer-role)
            'submitted_by' => 'system',
        ]);

        @unlink($csv);
    }

    public function testImportInfersRoleFromFilenameWhenEnabled(): void
    {
        // Videos that encode role in filename suffix _F / _R
        $vF = Video::factory()->create(['original_name' => 'road_F.mp4']);
        $vR = Video::factory()->create(['original_name' => 'rear_R.mov']);

        $csv = $this->writeCsv([
            ["\xEF\xBB\xBFroad_F.mp4", '00:10', '00:20', 'front', '', '', ''],
            // filename contains BOM; should be trimmed
            ['rear_R.mov', '15', '45', 'rear', '', '', ''],
        ]);

        // Act
        $result = $this->infoImporter->import($csv, ['infer-role' => true]);
        $resultArray = $result->toArray();

        $this->assertContains(['created' => 2, 'updated' => 0, 'warnings' => 0], $resultArray);

        $this->assertDatabaseHas('clips', [
            'video_id' => $vF->id,
            'start_sec' => 10,
            'end_sec' => 20,
            'role' => 'F',
            'note' => 'front',
        ]);
        $this->assertDatabaseHas('clips', [
            'video_id' => $vR->id,
            'start_sec' => 15,
            'end_sec' => 45,
            'role' => 'R',
            'note' => 'rear',
        ]);

        @unlink($csv);
    }

    public function testImportWarnsOnUnknownVideoAndInvalidTime(): void
    {
        $warnings = [];
        $csv = $this->writeCsv([
            // Unknown video + two invalid times -> 3 warnings total
            ['not_found.mp4', 'xx:yy', 'aa', 'note', '', '', ''],
        ]);

        $result = $this->infoImporter->import($csv, [], function (string $msg) use (&$warnings) {
            $warnings[] = $msg;
        });

        $this->assertContains(['created' => 0, 'updated' => 0, 'warnings' => 3], $result->toArray());
        $this->assertCount(3, $warnings);

        $invalidTimeCount = count(array_filter($warnings, fn ($m) => str_contains($m, 'Ungültige Zeitangabe')));
        $notFoundCount = count(array_filter($warnings, fn ($m) => str_contains($m, 'Kein Video gefunden')));

        $this->assertSame(2, $invalidTimeCount, 'Expected two invalid time warnings (start and end).');
        $this->assertSame(1, $notFoundCount, 'Expected one "video not found" warning.');

        @unlink($csv);
    }


    public function testImportParsesHmsAndSecondsCorrectly(): void
    {
        $video = Video::factory()->create(['original_name' => 'hms.mp4']);

        $csv = $this->writeCsv([
            // 1:02:03 -> 3723 seconds; end "75" -> 75 seconds
            ['hms.mp4', '1:02:03', '75', 'timed', 'B', '', 'tester'],
        ]);

        $result = $this->infoImporter->import($csv);

        $this->assertContains(['created' => 1, 'updated' => 0, 'warnings' => 0], $result->toArray());

        $this->assertDatabaseHas('clips', [
            'video_id' => $video->id,
            'start_sec' => 3723,
            'end_sec' => 75,
            'note' => 'timed',
            'bundle_key' => 'B',
            'submitted_by' => 'tester',
        ]);

        @unlink($csv);
    }

    public function testImportResolvesPreferredChannelByName(): void
    {
        $video = Video::factory()->create(['original_name' => 'pref_by_name.mp4']);
        $channel = \App\Models\Channel::factory()->create(['name' => 'Highway West']);

        $csv = $this->writeCsv([
            ['pref_by_name.mp4', '00:00', '00:10', 'n', '', '', 'alice', 'highway west'],
        ]);

        $result = $this->infoImporter->import($csv);

        $this->assertSame(0, $result->stats->warnings);
        $this->assertDatabaseHas('clips', [
            'video_id' => $video->id,
            'preferred_channel' => 'highway west',
            'preferred_channel_id' => $channel->getKey(),
        ]);

        @unlink($csv);
    }

    public function testImportResolvesPreferredChannelById(): void
    {
        $video = Video::factory()->create(['original_name' => 'pref_by_id.mp4']);
        $channel = \App\Models\Channel::factory()->create();

        $csv = $this->writeCsv([
            ['pref_by_id.mp4', '00:00', '00:10', 'n', '', '', 'alice', (string) $channel->getKey()],
        ]);

        $result = $this->infoImporter->import($csv);

        $this->assertSame(0, $result->stats->warnings);
        $this->assertDatabaseHas('clips', [
            'video_id' => $video->id,
            'preferred_channel_id' => $channel->getKey(),
        ]);

        @unlink($csv);
    }

    public function testImportWarnsAndStoresRawValueForUnknownPreferredChannel(): void
    {
        $video = Video::factory()->create(['original_name' => 'pref_unknown.mp4']);

        $warnings = [];
        $csv = $this->writeCsv([
            ['pref_unknown.mp4', '00:00', '00:10', 'n', '', '', 'alice', 'No Such Channel'],
        ]);

        $result = $this->infoImporter->import($csv, [], function (string $m) use (&$warnings): void {
            $warnings[] = $m;
        });

        $this->assertSame(1, $result->stats->warnings);
        $this->assertNotEmpty($warnings);
        $this->assertDatabaseHas('clips', [
            'video_id' => $video->id,
            'preferred_channel' => 'No Such Channel',
            'preferred_channel_id' => null,
        ]);

        @unlink($csv);
    }

    public function testImportWithoutPreferredChannelColumnKeepsExistingBehaviour(): void
    {
        $video = Video::factory()->create(['original_name' => 'legacy.mp4']);

        // 7-column row (no preferred_channel) — array_pad fills the 8th slot with ''.
        $csv = $this->writeCsv([
            ['legacy.mp4', '00:00', '00:10', 'n', '', '', 'alice'],
        ]);

        $result = $this->infoImporter->import($csv);

        $this->assertSame(0, $result->stats->warnings);
        $this->assertDatabaseHas('clips', [
            'video_id' => $video->id,
            'preferred_channel' => null,
            'preferred_channel_id' => null,
        ]);

        @unlink($csv);
    }

    public function testReimportUpdatesPreferredChannelOnExistingClip(): void
    {
        $video = Video::factory()->create(['original_name' => 'reimport.mp4']);
        $channel = \App\Models\Channel::factory()->create(['name' => 'Second Lane']);

        $first = $this->writeCsv([['reimport.mp4', '00:00', '00:10', 'n', '', '', 'alice']]);
        $this->infoImporter->import($first);
        @unlink($first);

        $second = $this->writeCsv([['reimport.mp4', '00:00', '00:10', 'n', '', '', 'alice', 'Second Lane']]);
        $result = $this->infoImporter->import($second);
        @unlink($second);

        $this->assertSame(1, $result->stats->updated);
        $this->assertDatabaseHas('clips', [
            'video_id' => $video->id,
            'preferred_channel' => 'Second Lane',
            'preferred_channel_id' => $channel->getKey(),
        ]);
    }

    public function testReimportNullsPreferredChannelIdWhenChannelBecomesPaused(): void
    {
        $video = Video::factory()->create(['original_name' => 'pref_paused.mp4']);
        $channel = \App\Models\Channel::factory()->create(['name' => 'Pause Lane']);

        $csv = $this->writeCsv([
            ['pref_paused.mp4', '00:00', '00:10', 'n', '', '', 'alice', 'Pause Lane'],
        ]);

        $first = $this->infoImporter->import($csv);
        $this->assertSame(0, $first->stats->warnings);
        $this->assertDatabaseHas('clips', [
            'video_id' => $video->id,
            'preferred_channel' => 'Pause Lane',
            'preferred_channel_id' => $channel->getKey(),
        ]);

        // Channel is paused between imports; the same raw value now resolves to null.
        $channel->update(['is_video_reception_paused' => true]);

        $second = $this->infoImporter->import($csv);

        $this->assertSame(1, $second->stats->warnings);
        $this->assertSame(1, $second->stats->updated);
        $this->assertDatabaseHas('clips', [
            'video_id' => $video->id,
            'preferred_channel' => 'Pause Lane',
            'preferred_channel_id' => null,
        ]);

        @unlink($csv);
    }

    public function testRowsReachOnlyTheGivenVideosWithAnExactNameFirst(): void
    {
        $stored = Video::factory()->create(['original_name' => 'stored.mp4']);
        $lower = Video::factory()->create(['original_name' => 'drive.mp4']);
        $upper = Video::factory()->create(['original_name' => 'DRIVE.mp4']);
        $mixed = Video::factory()->create(['original_name' => 'Crossing.MP4']);
        $csv = $this->writeCsv([
            ['DRIVE.mp4', '', '', 'exact'],
            ['crossing.mp4', '', '', 'other case'],
            ['stored.mp4', '', '', 'not uploaded'],
        ]);
        $warnings = [];

        $result = $this->infoImporter->importFromStream(
            fopen($csv, 'rb'),
            [],
            static function (string $message) use (&$warnings): void {
                $warnings[] = $message;
            },
            collect([$lower, $upper, $mixed]),
        );

        $this->assertSame(2, $result->stats->created);
        $this->assertSame("Kein Video gefunden für filename='stored.mp4'", implode('', $warnings));
        $this->assertSame('exact', $upper->clips()->sole()->note);
        $this->assertSame('other case', $mixed->clips()->sole()->note);
        $this->assertSame(0, $lower->clips()->count());
        $this->assertSame(0, $stored->clips()->count());
    }

    public function testEmptyFilesImportNothing(): void
    {
        Storage::fake('import');
        Storage::disk('import')->put('empty.csv', '');
        $path = Storage::disk('import')->path('empty.csv');

        $this->assertSame(0, $this->infoImporter->import($path)->stats->created);
        $this->assertSame(
            0,
            $this->infoImporter->importInfoFromDisk(Storage::disk('import'), 'empty.csv')->stats->created
        );
    }

    public function testRowsWithoutFileNameAreSkippedSilently(): void
    {
        $result = $this->infoImporter->import($this->writeCsv([['', '00:05', '00:20', 'note']]));

        $this->assertSame(0, $result->stats->created);
        $this->assertSame(0, $result->stats->warnings);
    }

    public function testRoleStaysEmptyWhenTheFileNameTellsNone(): void
    {
        $video = Video::factory()->create(['original_name' => 'drive.mp4']);

        $this->infoImporter->import($this->writeCsv([['drive.mp4']]), ['infer-role' => true]);

        $this->assertNull($video->clips()->sole()->role);
    }

    public function testMissingFileOnTheDiskIsReported(): void
    {
        Storage::fake('import');
        $this->expectExceptionObject(new RuntimeException('Kann CSV nicht lesen: missing.csv'));

        $this->infoImporter->importInfoFromDisk(Storage::disk('import'), 'missing.csv');
    }

    public function testMissingLocalFileIsReported(): void
    {
        $this->expectExceptionObject(new RuntimeException('Kann CSV nicht öffnen: /missing/info.csv'));

        $this->infoImporter->import('/missing/info.csv');
    }

    public function testLaterCsvDescribesThePlaceholderClipOfTheUploader(): void
    {
        $uploader = User::factory()->create();
        $video = Video::factory()->create(['original_name' => 'late.mp4']);
        $placeholder = Clip::query()->create([
            'video_id' => $video->getKey(),
            'user_id' => $uploader->getKey(),
            'submitted_by' => 'Mara',
        ]);

        $result = $this->infoImporter->import($this->writeCsv([
            ['late.mp4', '00:10', '00:25', 'Front', 'B1', 'F'],
            ['late.mp4', '00:30', '00:40', 'Later'],
        ]));

        $this->assertSame(1, $result->stats->updated);
        $this->assertSame(1, $result->stats->created);
        $placeholder->refresh();
        $this->assertSame([10, 25, 'F', 'Front', 'B1', 'Mara'], array_values($placeholder->only([
            'start_sec', 'end_sec', 'role', 'note', 'bundle_key', 'submitted_by',
        ])));
        $this->assertTrue($placeholder->user->is($uploader));
        $this->assertSame(2, $video->clips()->count());
    }

    public function testClipThatIsAlreadyDescribedIsNotTakenAsPlaceholder(): void
    {
        $video = Video::factory()->create(['original_name' => 'late.mp4']);
        $described = Clip::query()->create([
            'video_id' => $video->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'note' => 'Whole video',
        ]);

        $this->infoImporter->import($this->writeCsv([['late.mp4', '00:10', '00:25']]));

        $this->assertNull($described->refresh()->start_sec);
        $this->assertSame(2, $video->clips()->count());
    }
}
