<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\Import\ClipImportSettings;
use App\Models\Clip;
use App\Models\Video;
use App\Repository\ClipRepository;
use App\ValueObjects\ClipImportData;
use App\ValueObjects\ClipImportResult;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use RuntimeException;

class InfoImporter
{
    private const string CSV_DELIMITER = ';';
    private const int ROW_COLUMNS = 9;

    public function __construct(
        private readonly PreferredChannelService $preferredChannelService,
        private readonly EventCategoryService $eventCategories,
        private readonly ClipRepository $clips,
    ) {
    }

    /**
     * Import clip information from a CSV file.
     *
     * @param  array{infer-role?:bool, default-bundle?:string|null, default-submitter?:string|null}  $options
     * @param  callable(string):void|null  $onWarning  Optional callback for warnings
     * @return ClipImportResult
     * @deprecated use importFromStream or importInfoFromDisk instead
     */
    public function import(string $csvPath, array $options = [], ?callable $onWarning = null): ClipImportResult
    {
        $settings = $this->settingsFrom($options, $onWarning);

        $fh = $this->openCsvOrFail($csvPath);
        $result = ClipImportResult::empty();

        // Read and ignore the header line. If there is no header, return empty stats.
        if ($this->readHeader($fh) === false) {
            fclose($fh);
            return $result;
        }

        while (($row = fgetcsv($fh, 0, self::CSV_DELIMITER)) !== false) {
            $this->processRow($row, $settings, $result);
        }

        fclose($fh);

        return $result;
    }

    /**
     * Import clip information from a CSV file stored on the given disk.
     *
     * @param  Filesystem  $disk
     * @param  string  $path
     * @param  array  $options
     * @param  callable|null  $onWarning
     * @param  Collection<int, Video>|null  $videos  the videos uploaded with the file; only these can match a row
     * @return ClipImportResult
     */
    public function importInfoFromDisk(
        Filesystem $disk,
        string $path,
        array $options = [],
        ?callable $onWarning = null,
        ?Collection $videos = null,
    ): ClipImportResult {
        $stream = $disk->readStream($path);

        if ($stream === null) {
            throw new RuntimeException("Kann CSV nicht lesen: {$path}");
        }

        return $this->importFromStream($stream, $options, $onWarning, $videos);
    }

    /**
     * Import clip information from an open CSV stream and close it.
     *
     * @param  resource  $stream
     * @param  array  $options
     * @param  callable|null  $onWarning
     * @param  Collection<int, Video>|null  $videos  the videos uploaded with the file; only these can match a row
     * @return ClipImportResult
     */
    public function importFromStream(
        $stream,
        array $options = [],
        ?callable $onWarning = null,
        ?Collection $videos = null,
    ): ClipImportResult {
        $settings = $this->settingsFrom($options, $onWarning, $videos);
        $result = ClipImportResult::empty();

        if ($this->readHeader($stream) === false) {
            fclose($stream);
            return $result;
        }

        while (($row = fgetcsv($stream, 0, self::CSV_DELIMITER)) !== false) {
            $this->processRow($row, $settings, $result);
        }

        fclose($stream);
        return $result;
    }


    // === Pipeline steps =======================================================

    /**
     * Normalize and extract importer options.
     * @return array{0:bool,1:string,2:string}
     */
    private function parseOptions(array $options): array
    {
        $inferRole = (bool)($options['infer-role'] ?? false);
        $defaultBundle = (string)($options['default-bundle'] ?? '');
        $defaultSubmitter = (string)($options['default-submitter'] ?? '');

        return [$inferRole, $defaultBundle, $defaultSubmitter];
    }

    /**
     * Open CSV file or throw if it cannot be opened.
     * @return resource
     */
    private function openCsvOrFail(string $csvPath)
    {
        $fh = @fopen($csvPath, 'rb');
        if ($fh === false) {
            // Keep original user-facing message
            throw new RuntimeException("Kann CSV nicht öffnen: {$csvPath}");
        }
        return $fh;
    }

    /**
     * Read the first line (header) and return it, or false if none exists.
     * @param  resource  $fh
     * @return string|false
     */
    private function readHeader($fh): string|false
    {
        return fgets($fh);
    }

    /**
     * @param  array{infer-role?:bool, default-bundle?:string|null, default-submitter?:string|null}  $options
     * @param  callable(string):void|null  $onWarning
     * @param  Collection<int, Video>|null  $videos
     * @return ClipImportSettings
     */
    private function settingsFrom(
        array $options,
        ?callable $onWarning,
        ?Collection $videos = null,
    ): ClipImportSettings {
        [$inferRole, $defaultBundle, $defaultSubmitter] = $this->parseOptions($options);

        return new ClipImportSettings(
            inferRole: $inferRole,
            defaultBundle: (string)$defaultBundle,
            defaultSubmitter: (string)$defaultSubmitter,
            onWarning: $onWarning,
            videos: $videos,
        );
    }

    /**
     * Process a single CSV row.
     * @param  array  $row
     * @param  ClipImportSettings  $settings
     * @param  ClipImportResult  $result
     * @return void
     */
    private function processRow(array $row, ClipImportSettings $settings, ClipImportResult $result): void
    {
        $inferRole = $settings->inferRole;
        $onWarning = $settings->onWarning();
        [$filename, $start, $end, $note, $bundle, $role, $submittedBy, $preferredChannel, $categories]
            = $this->sanitizeRow($row);

        // Skip empty lines (no filename)
        if ($filename === '') {
            return;
        }

        $startSec = $this->parseTimeToSec($start, $onWarning, $result);
        $endSec = $this->parseTimeToSec($end, $onWarning, $result);

        $role = $this->inferRoleIfNeeded($filename, $role, $inferRole);
        [$bundle, $submittedBy] = $this->applyDefaults(
            $bundle,
            $submittedBy,
            $settings->defaultBundle,
            $settings->defaultSubmitter
        );

        $baseName = basename($filename);

        $preferredChannelId = $this->resolvePreferredChannel($preferredChannel, $baseName, $onWarning, $result);

        $categoryIds = $this->resolveCategories($categories, $baseName, $onWarning, $result);

        $video = $this->findVideoOrWarn($baseName, $settings, $result);
        if (!$video) {
            // Without a video, nothing more to do for this row
            return;
        }

        $data = new ClipImportData(
            note: $note,
            bundle: $bundle,
            submittedBy: $submittedBy,
            preferredChannel: $preferredChannel,
            preferredChannelId: $preferredChannelId,
            categoryIds: $categoryIds,
        );

        $clip = $this->findExistingClip(
            videoId: (int)$video->getKey(),
            startSec: $startSec,
            endSec: $endSec,
            role: $role
        );
        $placeholder = $clip === null ? $this->findPlaceholderClip($video) : null;

        if ($placeholder !== null) {
            $this->fillPlaceholderClip($placeholder, $startSec, $endSec, $role, $data);
            $result->addUpdated($placeholder);
        } elseif ($clip) {
            if ($this->updateClipIfDirty($clip, $data)) {
                $result->addUpdated($clip);
            }
        } else {
            $result->addCreated($this->createClip($video, $startSec, $endSec, $role, $data));
        }
    }

    /**
     * Resolve the raw preferred_channel value; warn + count a warning when a
     * non-empty value cannot be resolved (unknown channel or paused channel).
     *
     * @param  string  $rawValue
     * @param  string  $baseName
     * @param  callable(string):void|null  $onWarning
     * @param  ClipImportResult  $result
     * @return int|null resolved channel id or null
     */
    private function resolvePreferredChannel(
        string $rawValue,
        string $baseName,
        ?callable $onWarning,
        ClipImportResult $result
    ): ?int {
        if ($rawValue === '') {
            return null;
        }

        $channelId = $this->preferredChannelService->resolveRawValue($rawValue);
        if ($channelId === null) {
            $result->incrementWarnings();
            if ($onWarning) {
                $onWarning("preferred_channel '{$rawValue}' nicht gefunden oder pausiert für filename='{$baseName}'");
            }
        }

        return $channelId;
    }

    /**
     * Resolve the categories of a row; every unknown one is reported and left out.
     *
     * @param  callable(string):void|null  $onWarning
     * @return list<int>
     */
    private function resolveCategories(
        string $rawValue,
        string $baseName,
        ?callable $onWarning,
        ClipImportResult $result
    ): array {
        $resolved = $this->eventCategories->resolve($rawValue);
        foreach (array_keys($resolved->unknown) as $unknown) {
            $result->incrementWarnings();
            if ($onWarning) {
                $onWarning("Kategorie '{$unknown}' nicht gefunden für filename='{$baseName}'");
            }
        }

        return $resolved->ids;
    }

    /**
     * Ensure row has the expected number of columns and trim values (incl. BOM).
     * @param  list<string|null>  $row
     * @return list<string>
     */
    private function sanitizeRow(array $row): array
    {
        $row = array_pad($row, self::ROW_COLUMNS, '');
        return array_map(fn ($v) => $this->trimUtf8Bom((string)$v), $row);
    }

    /**
     * Infer role from filename if needed.
     * @param  string  $filename
     * @param  string  $role
     * @param  bool  $inferRole
     * @return string
     */
    private function inferRoleIfNeeded(string $filename, string $role, bool $inferRole): string
    {
        if (!$inferRole || $role !== '') {
            return $role;
        }

        if (preg_match('/_F(\.[A-Za-z0-9]+)?$/u', $filename)) {
            return 'F';
        }

        if (preg_match('/_R(\.[A-Za-z0-9]+)?$/u', $filename)) {
            return 'R';
        }

        return $role;
    }

    /**
     * Apply default bundle/submitter if the respective value is empty.
     * @return array{0:string,1:string}
     */
    private function applyDefaults(
        string $bundle,
        string $submittedBy,
        string $defaultBundle,
        string $defaultSubmitter
    ): array {
        if ($bundle === '' && $defaultBundle !== '') {
            $bundle = $defaultBundle;
        }
        if ($submittedBy === '' && $defaultSubmitter !== '') {
            $submittedBy = $defaultSubmitter;
        }

        return [$bundle, $submittedBy];
    }

    /**
     * Find video by original name or issue a warning.
     * @param  string  $baseName
     * @param  ClipImportSettings  $settings
     * @param  ClipImportResult  $result
     * @return Video|null
     */
    private function findVideoOrWarn(string $baseName, ClipImportSettings $settings, ClipImportResult $result): ?Video
    {
        $onWarning = $settings->onWarning();
        $video = $settings->videos === null
            ? Video::query()->where('original_name', $baseName)->first()
            : $this->findUploadedVideo($baseName, $settings->videos);

        if (!$video) {
            $result->incrementWarnings();
            if ($onWarning) {
                // Keep original user-facing message
                $onWarning("Kein Video gefunden für filename='{$baseName}'");
            }
        }

        return $video;
    }

    /**
     * Find the video of the current upload by file name, an exact match before one in different case.
     *
     * @param  string  $baseName
     * @param  Collection<int, Video>  $videos
     * @return Video|null
     */
    private function findUploadedVideo(string $baseName, Collection $videos): ?Video
    {
        return $videos->first(static fn (Video $video): bool => $video->original_name === $baseName)
            ?? $videos->first(
                static fn (Video $video): bool => mb_strtolower((string)$video->original_name)
                    === mb_strtolower($baseName)
            );
    }

    /**
     * Find existing clip by video ID, start/end seconds, and role.
     * @param  int  $videoId
     * @param  int|null  $startSec
     * @param  int|null  $endSec
     * @param  string  $role
     * @return Clip|null
     */
    private function findExistingClip(int $videoId, ?int $startSec, ?int $endSec, string $role): ?Clip
    {
        return Clip::query()
            ->where('video_id', $videoId)
            ->when(
                $startSec !== null,
                fn ($q) => $q->where('start_sec', $startSec),
                fn ($q) => $q->whereNull('start_sec')
            )
            ->when(
                $endSec !== null,
                fn ($q) => $q->where('end_sec', $endSec),
                fn ($q) => $q->whereNull('end_sec')
            )
            ->when(
                $role !== '',
                fn ($q) => $q->where('role', $role),
                fn ($q) => $q->whereNull('role')
            )
            ->first();
    }

    /**
     * The clip a WebDAV video without a CSV line got only to belong to its uploader.
     *
     * Nobody has described it yet, so the first described clip takes its place instead of being
     * added next to it.
     */
    private function findPlaceholderClip(Video $video): ?Clip
    {
        $clips = Clip::query()->where('video_id', $video->getKey())->limit(2)->get();
        $clip = $clips->count() === 1 ? $clips->first() : null;
        $description = ['start_sec', 'end_sec', 'role', 'note', 'bundle_key', 'preferred_channel'];

        return $clip !== null && $clip->user_id !== null && array_filter($clip->only($description), filled(...)) === []
            ? $clip
            : null;
    }

    /**
     * Describe the placeholder clip with the imported row; it keeps the account it belongs to.
     */
    private function fillPlaceholderClip(
        Clip $clip,
        ?int $startSec,
        ?int $endSec,
        string $role,
        ClipImportData $data
    ): void {
        $clip->fill([
            'start_sec' => $startSec,
            'end_sec' => $endSec,
            'role' => $role !== '' ? $role : null,
        ])->save();

        $this->updateClipIfDirty($clip, $data);
    }

    /**
     * Overwrite the clip with any non-empty imported field that differs from the stored value.
     * @return bool whether the clip was changed and saved
     */
    private function updateClipIfDirty(Clip $clip, ClipImportData $data): bool
    {
        $dirty = false;

        if ($data->note !== '' && $clip->note !== $data->note) {
            $clip->note = $data->note;
            $dirty = true;
        }
        if ($data->bundle !== '' && $clip->bundle_key !== $data->bundle) {
            $clip->bundle_key = $data->bundle;
            $dirty = true;
        }
        if ($data->submittedBy !== '' && $clip->submitted_by !== $data->submittedBy) {
            $clip->submitted_by = $data->submittedBy;
            $dirty = true;
        }
        if (
            $data->preferredChannel !== ''
            && ($clip->preferred_channel !== $data->preferredChannel
                || $clip->preferred_channel_id !== $data->preferredChannelId)
        ) {
            $clip->preferred_channel = $data->preferredChannel;
            $clip->preferred_channel_id = $data->preferredChannelId;
            $dirty = true;
        }

        if ($dirty) {
            $clip->save();
        }

        $hasNewCategories = $data->categoryIds !== []
            && $this->clips->syncCategories($clip, $data->categoryIds);

        return $dirty || $hasNewCategories;
    }

    /**
     * Create a new clip from an imported row.
     * @return Clip
     */
    private function createClip(
        Video $video,
        ?int $startSec,
        ?int $endSec,
        string $role,
        ClipImportData $data
    ): Clip {
        $clip = Clip::query()->create([
            'video_id' => $video->getKey(),
            'start_sec' => $startSec,
            'end_sec' => $endSec,
            'role' => $role !== '' ? $role : null,
            ...$data->toClipAttributes(),
        ]);
        $this->clips->syncCategories($clip, $data->categoryIds);

        return $clip;
    }

    // === Existing helpers (behavior preserved) ================================

    private function parseTimeToSec(?string $s, ?callable $onWarning, ClipImportResult $result): ?int
    {
        $s = trim((string)$s);
        if ($s === '') {
            return null;
        }

        if (preg_match('/^(?:(\d+):)?([0-5]?\d):([0-5]\d)$/', $s, $m)) {
            $h = (int)($m[1] ?? 0);
            $mm = (int)$m[2];
            $ss = (int)$m[3];

            return $h * 3600 + $mm * 60 + $ss;
        }

        if (ctype_digit($s)) {
            return (int)$s;
        }

        $result->incrementWarnings();
        if ($onWarning) {
            // Keep original user-facing message
            $onWarning("Ungültige Zeitangabe: '{$s}' (erwartet MM:SS oder H:MM:SS oder Sekunden)");
        }

        return null;
    }

    private function trimUtf8Bom(string $v): string
    {
        if (strncmp($v, "\xEF\xBB\xBF", 3) === 0) {
            $v = substr($v, 3);
        }

        return trim($v);
    }
}
