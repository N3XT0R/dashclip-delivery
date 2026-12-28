<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\Import\InfoCsvProblemDto;
use App\DTO\Zip\ZipArchiveContentsDto;

/**
 * Checks the info CSV files of an uploaded archive before anything of it is ingested.
 *
 * Mirrors what {@see InfoImporter} reads: semicolon separated columns in a fixed
 * order behind a header line. Every finding that the importer would only log as a
 * warning is reported here, so an upload is either imported completely or not at all.
 * A single file can also be checked before it is packed, with every rule that does
 * not need the videos.
 */
class InfoCsvValidationService
{
    /** @var list<string> */
    public const array COLUMNS = [
        'filename',
        'start',
        'end',
        'note',
        'bundle',
        'role',
        'submitted_by',
        'preferred_channel',
        'categories',
    ];

    /** Files written before preferred_channel and categories existed are still accepted. */
    private const int MIN_COLUMNS = 7;

    private const string DELIMITER = ';';

    private const string TIME_PATTERN = '/^(?:(\d+):)?([0-5]?\d):([0-5]\d)$/';

    public function __construct(
        private readonly PreferredChannelService $preferredChannelService,
        private readonly EventCategoryService $eventCategories,
    ) {
    }

    /**
     * Validate every CSV file of the archive.
     *
     * @param ZipArchiveContentsDto $archive top-level contents of the uploaded archive
     * @param list<string> $existingFileNames files already waiting in the upload folder
     * @return list<InfoCsvProblemDto> all problems found, empty when the archive can be imported
     */
    public function validateArchive(ZipArchiveContentsDto $archive, array $existingFileNames = []): array
    {
        $knownFiles = array_map('mb_strtolower', [...$archive->fileNames, ...$existingFileNames]);
        $problems = [];

        foreach ($archive->csvContents as $file => $contents) {
            array_push($problems, ...$this->validateFile($file, $contents, $knownFiles));
        }

        return $problems;
    }

    /**
     * Validate one CSV file before it is packed, without the videos it describes.
     *
     * Whether each named video is part of the archive can only be checked on upload,
     * so that rule is left out here and stays active for the archive.
     *
     * @param string $file name of the CSV file
     * @param string $contents raw file contents
     * @return list<InfoCsvProblemDto> all problems found that do not depend on the videos
     */
    public function validateWithoutVideos(string $file, string $contents): array
    {
        return $this->validateFile($file, $contents, null);
    }

    /**
     * @param string $file name of the CSV file
     * @param string $contents raw file contents
     * @param list<string>|null $knownFiles lower-cased names of the files that will be ingested,
     *     null to skip the check that each named video is present
     * @return list<InfoCsvProblemDto>
     */
    private function validateFile(string $file, string $contents, ?array $knownFiles): array
    {
        $records = $this->parseRecords($contents);
        $header = array_shift($records);

        if ($header === null) {
            return [new InfoCsvProblemDto($file, null, 'empty')];
        }

        if (!$this->isValidHeader($header)) {
            return [new InfoCsvProblemDto($file, 1, 'header', ['columns' => implode(';', self::COLUMNS)])];
        }

        $problems = [];
        foreach ($records as $index => $record) {
            array_push($problems, ...$this->validateRecord($file, $index + 2, $record, $knownFiles));
        }

        return $problems;
    }

    /**
     * @param string $contents raw CSV contents
     * @return list<list<string>> records without the byte order mark
     */
    private function parseRecords(string $contents): array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $stream = fopen('php://memory', 'r+b');
        fwrite($stream, $contents);
        rewind($stream);

        $records = [];
        while (($record = fgetcsv($stream, 0, self::DELIMITER, escape: '')) !== false) {
            $records[] = array_map(static fn (?string $value): string => trim((string)$value), $record);
        }
        fclose($stream);

        return $records;
    }

    /**
     * The header may annotate a column in brackets, e.g. "start(MM:SS)".
     *
     * @param list<string> $header
     * @return bool
     */
    private function isValidHeader(array $header): bool
    {
        $names = array_map(
            static fn (string $name): string => mb_strtolower(trim((string)preg_replace('/\(.*$/s', '', $name))),
            $header
        );

        return count($names) >= self::MIN_COLUMNS
            && $names === array_slice(self::COLUMNS, 0, count($names));
    }

    /**
     * @param string $file name of the CSV file
     * @param int $line line number of the record
     * @param list<string> $record values of the record
     * @param list<string>|null $knownFiles lower-cased names of the files that will be ingested,
     *     null to skip the check that each named video is present
     * @return list<InfoCsvProblemDto>
     */
    private function validateRecord(string $file, int $line, array $record, ?array $knownFiles): array
    {
        if (implode('', $record) === '') {
            return [];
        }

        if (count($record) > count(self::COLUMNS)) {
            return [new InfoCsvProblemDto($file, $line, 'too_many_columns', ['count' => (string)count(self::COLUMNS)])];
        }

        $values = array_combine(self::COLUMNS, array_pad($record, count(self::COLUMNS), ''));
        $problems = [];

        if ($values['filename'] === '') {
            $problems[] = new InfoCsvProblemDto($file, $line, 'filename_missing');
        } elseif ($knownFiles !== null
            && !in_array(mb_strtolower(basename($values['filename'])), $knownFiles, true)) {
            $problems[] = new InfoCsvProblemDto($file, $line, 'video_missing', ['filename' => $values['filename']]);
        }

        array_push($problems, ...$this->validateTimes($file, $line, $values['start'], $values['end']));

        if ($values['preferred_channel'] !== ''
            && $this->preferredChannelService->resolveRawValue($values['preferred_channel']) === null) {
            $problems[] = new InfoCsvProblemDto($file, $line, 'channel_unknown', ['channel' => $values['preferred_channel']]);
        }

        foreach ($this->eventCategories->resolve($values['categories'])->unknown as $value => $suggestion) {
            $problems[] = $suggestion === null
                ? new InfoCsvProblemDto($file, $line, 'category_unknown', ['category' => (string) $value])
                : new InfoCsvProblemDto(
                    $file,
                    $line,
                    'category_misspelled',
                    ['category' => (string) $value, 'suggestion' => $suggestion],
                );
        }

        return $problems;
    }

    /**
     * @param string $file name of the CSV file
     * @param int $line line number of the record
     * @param string $start raw start value
     * @param string $end raw end value
     * @return list<InfoCsvProblemDto>
     */
    private function validateTimes(string $file, int $line, string $start, string $end): array
    {
        $problems = [];
        $seconds = [];

        foreach (['start' => $start, 'end' => $end] as $column => $value) {
            $seconds[$column] = $this->toSeconds($value);
            if ($value !== '' && $seconds[$column] === null) {
                $problems[] = new InfoCsvProblemDto($file, $line, 'invalid_time', ['column' => $column, 'value' => $value]);
            }
        }

        if ($seconds['start'] !== null && $seconds['end'] !== null && $seconds['end'] <= $seconds['start']) {
            $problems[] = new InfoCsvProblemDto($file, $line, 'end_before_start', ['start' => $start, 'end' => $end]);
        }

        return $problems;
    }

    /**
     * @param string $value MM:SS, H:MM:SS or whole seconds
     * @return int|null seconds, null when empty or not a valid time
     */
    private function toSeconds(string $value): ?int
    {
        if (ctype_digit($value)) {
            return (int)$value;
        }

        if (preg_match(self::TIME_PATTERN, $value, $match) !== 1) {
            return null;
        }

        return (int)$match[1] * 3600 + (int)$match[2] * 60 + (int)$match[3];
    }
}
