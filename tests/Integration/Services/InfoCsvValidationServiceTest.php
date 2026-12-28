<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\DTO\Import\InfoCsvProblemDto;
use App\DTO\Zip\ZipArchiveContentsDto;
use App\Models\Channel;
use App\Models\EventCategory;
use App\Services\InfoCsvValidationService;
use Tests\DatabaseTestCase;

final class InfoCsvValidationServiceTest extends DatabaseTestCase
{
    private const string HEADER = "filename;start;end;note;bundle;role;submitted_by;preferred_channel\n";

    public function testAcceptsTheExampleFilesAgainstMatchingVideosAndChannel(): void
    {
        Channel::query()->where('name', 'DashboardHeroes')->update(['is_video_reception_paused' => false]);
        $videos = ['ueberholmanoever.mp4', 'ampel_front_F.mp4', 'ampel_heck_R.mp4', 'verkehrsinsel.mp4'];
        $csv = (string)file_get_contents(public_path('downloads/info-beispiel.csv'));

        $problems = $this->validate([...$videos, 'info.csv'], ['info.csv' => $csv]);

        $this->assertSame([], $problems);
    }

    public function testAcceptsAnnotatedSevenColumnHeaderEmptyLinesAndVideosAlreadyInTheFolder(): void
    {
        $csv = "filename(Name);start(MM:SS);end;note;bundle;role;submitted_by\n\n;;\nOLD.MP4;1:02:03;1:02:04;\"a;b\";;;\n";

        $problems = app(InfoCsvValidationService::class)
            ->validateArchive(new ZipArchiveContentsDto(['info.csv'], ['info.csv' => $csv]), ['old.mp4']);

        $this->assertSame([], $problems);
    }

    public function testReportsUnknownCategoriesWithASuggestionForTypos(): void
    {
        $this->app->setLocale('de');
        EventCategory::factory()->inactive()->create(['slug' => 'retired']);
        $csv = "filename;start;end;note;bundle;role;submitted_by;preferred_channel;categories\n"
            . "a.mp4;;;;;;;;wildwechsel, NEAR-MISS , Severe weather\n"
            . "a.mp4;;;;;;;;Wildwexel,Blumen,retired\n";

        $problems = $this->app->make(InfoCsvValidationService::class)->validateWithoutVideos('info.csv', $csv);

        $this->assertSame([
            'info.csv, Zeile 3: Die Kategorie "Wildwexel" gibt es nicht. Meintest du "Wildwechsel"?',
            'info.csv, Zeile 3: Die Kategorie "Blumen" gibt es nicht.'
                . ' Die verfügbaren Kategorien stehen in der Anleitung.',
            'info.csv, Zeile 3: Die Kategorie "retired" gibt es nicht.'
                . ' Die verfügbaren Kategorien stehen in der Anleitung.',
        ], array_map(static fn (InfoCsvProblemDto $problem): string => $problem->message(), $problems));
    }

    public function testRejectsEmptyFileAndWrongHeader(): void
    {
        $problems = $this->validate(['a.csv', 'b.csv'], [
            'a.csv' => "\xEF\xBB\xBF",
            'b.csv' => "filename;hash;size_mb;start;end;note;bundle;role;submitted_by\nvideo.mp4;abc;1;;;;;;\n",
        ]);

        $this->assertSame([['a.csv', null, 'empty'], ['b.csv', 1, 'header']], $this->summarize($problems));
    }

    public function testReportsEveryInvalidValueWithItsLine(): void
    {
        Channel::factory()->paused()->create(['name' => 'Paused']);
        $csv = self::HEADER
            .";00:10;;note;;;;\n"
            ."missing.mp4;;;;;;;\n"
            ."video.mp4;1:5;abc;;;;;\n"
            ."video.mp4;00:20;00:10;;;;;Unknown\n"
            ."video.mp4;10;10;;;;;Paused\n"
            ."video.mp4;;;;;;;;;extra\n";

        $problems = $this->validate(['video.mp4', 'info.csv'], ['info.csv' => $csv]);

        $this->assertSame([
            ['info.csv', 2, 'filename_missing'],
            ['info.csv', 3, 'video_missing'],
            ['info.csv', 4, 'invalid_time'],
            ['info.csv', 4, 'invalid_time'],
            ['info.csv', 5, 'end_before_start'],
            ['info.csv', 5, 'channel_unknown'],
            ['info.csv', 6, 'end_before_start'],
            ['info.csv', 6, 'channel_unknown'],
            ['info.csv', 7, 'too_many_columns'],
        ], $this->summarize($problems));
        $this->assertSame(['column' => 'end', 'value' => 'abc'], $problems[3]->parameters);
    }

    public function testSingleFileCheckAppliesTheArchiveRulesExceptVideoPresence(): void
    {
        $csv = self::HEADER
            .";00:10;;note;;;;\n"
            ."not-packed-yet.mp4;;;;;;;\n"
            ."video.mp4;00:20;00:10;;;;;Unknown\n";

        $problems = app(InfoCsvValidationService::class)->validateWithoutVideos('info.csv', $csv);

        $this->assertSame([
            ['info.csv', 2, 'filename_missing'],
            ['info.csv', 4, 'end_before_start'],
            ['info.csv', 4, 'channel_unknown'],
        ], $this->summarize($problems));
    }

    public function testSingleFileCheckRejectsAWrongHeader(): void
    {
        $problems = app(InfoCsvValidationService::class)
            ->validateWithoutVideos('info.csv', "name;start;end\nvideo.mp4;;\n");

        $this->assertSame([['info.csv', 1, 'header']], $this->summarize($problems));
    }

    public function testDescribesProblemsWithFileAndLine(): void
    {
        app()->setLocale('de');

        $this->assertSame(
            'info.csv, Zeile 3: Das Video "x.mp4" ist nicht im ZIP-Archiv enthalten.',
            (new InfoCsvProblemDto('info.csv', 3, 'video_missing', ['filename' => 'x.mp4']))->message()
        );
        $this->assertSame('info.csv: Die Datei ist leer.', (new InfoCsvProblemDto('info.csv', null, 'empty'))->message());
    }

    /**
     * @param list<string> $fileNames
     * @param array<string, string> $csvContents
     * @return list<InfoCsvProblemDto>
     */
    private function validate(array $fileNames, array $csvContents): array
    {
        return app(InfoCsvValidationService::class)
            ->validateArchive(new ZipArchiveContentsDto($fileNames, $csvContents));
    }

    /**
     * @param list<InfoCsvProblemDto> $problems
     * @return list<array{0: string, 1: int|null, 2: string}>
     */
    private function summarize(array $problems): array
    {
        return array_map(static fn (InfoCsvProblemDto $problem): array => [$problem->file, $problem->line, $problem->reason], $problems);
    }
}
