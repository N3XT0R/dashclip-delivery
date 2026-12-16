<?php

declare(strict_types=1);

namespace App\Services;

use App\Constants\Config\FFMPEGConfigEntry;
use App\Exceptions\InvalidTimeRangeException;
use App\Exceptions\PreviewGenerationException;
use App\Facades\Cfg;
use App\Facades\DynamicStorage;
use App\Facades\PathBuilder;
use App\Models\Clip;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ProtoneMedia\LaravelFFMpeg\PendingExport;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;
use Throwable;

class PreviewService
{
    /**
     * Generate a video preview for the given time range.
     * @param Filesystem $disk
     * @param string $relativePath
     * @param int|null $id
     * @param int|null $startSec
     * @param int|null $endSec
     * @param bool $autoCompression
     * @return string
     * @deprecated use generatePreviewForClip instead.
     */
    public function generatePreviewByDisk(
        Filesystem $disk,
        string $relativePath,
        ?int $id,
        ?int $startSec = 0,
        ?int $endSec = null,
        bool $autoCompression = false
    ): string {
        if ($endSec !== null && !$this->isValidRange($startSec, $endSec)) {
            throw new InvalidTimeRangeException($startSec, $endSec);
        }

        $targetDisk = config('preview.default_disk', 'public');
        $duration = $endSec !== null ? $endSec - $startSec : null;

        $previewDisk = Storage::disk($targetDisk);

        if ($id && $endSec) {
            $previewPath = PathBuilder::forPreview($id, $startSec, $endSec);
        } else {
            $fileHash = DynamicStorage::getHashForFilePath($disk, $relativePath);
            $previewPath = PathBuilder::forPreviewByHash($fileHash);
        }


        if ($previewDisk->exists($previewPath)) {
            return $previewDisk->url($previewPath);
        }

        $this->applyConfiguredBinary();

        try {
            $arguments = $autoCompression
                ? $this->adaptiveCompressionArguments($disk, $relativePath)
                : $this->ffmpegParams();

            $this->previewExport($disk, $relativePath, $startSec, $duration, $arguments)
                ->toDisk($targetDisk)
                ->save($previewPath);

            return $previewDisk->url($previewPath);
        } catch (Throwable $e) {
            throw PreviewGenerationException::fromDisk(
                $relativePath,
                $disk->path($relativePath),
                $e
            );
        }
    }

    /**
     * Generate a video preview for the given clip.
     * @param Clip $clip
     * @param Filesystem $previewDisk
     * @param bool $force
     * @return string path to the generated preview on preview disk
     */
    public function generatePreviewForClip(
        Clip $clip,
        Filesystem $previewDisk,
        bool $force = false
    ): string {
        $video = $clip->video;
        $sourceDisk = Storage::disk($video->disk);
        $relativePath = $video->path;
        $startSec = $clip->start_sec ?? 0;
        $endSec = $clip->end_sec;
        $duration = $endSec !== null ? $endSec - $startSec : null;


        if ($startSec !== null && !$this->isValidRange($startSec, $endSec)) {
            throw new InvalidTimeRangeException($startSec, $endSec);
        }

        $previewPath = PathBuilder::forPreviewByClip($clip);
        $exists = $previewDisk->exists($previewPath);

        if ($exists && !$force) {
            Log::info('Preview already exists for clip ' . $clip->getKey() . ' at ' . $previewPath, [
                'clip_id' => $clip->getKey(),
                'video_id' => $video->getKey(),
                'preview_path' => $previewDisk->path($previewPath),
            ]);
            return $previewPath;
        }

        $this->applyConfiguredBinary();

        try {
            $arguments = $this->adaptiveCompressionArguments($sourceDisk, $relativePath);

            $this->previewExport($sourceDisk, $relativePath, $startSec, $duration, $arguments)
                ->toDisk($previewDisk)
                ->visibility('public')
                ->save($previewPath);
        } catch (Throwable $e) {
            throw PreviewGenerationException::fromDisk(
                $relativePath,
                $sourceDisk->path($relativePath),
                $e
            );
        }
        return $previewPath;
    }


    /**
     * Check if a preview already exists for the given clip.
     * @param Clip $clip
     * @param Filesystem $previewDisk
     * @return bool
     */
    public function existsPreviewForClip(Clip $clip, Filesystem $previewDisk): bool
    {
        $previewPath = PathBuilder::forPreviewByClip($clip);
        return $previewDisk->exists($previewPath);
    }

    /**
     * Use the FFmpeg binary set in the application settings, if one is set.
     */
    private function applyConfiguredBinary(): void
    {
        $binary = Cfg::get(FFMPEGConfigEntry::BINARY, 'ffmpeg', null);
        if ($binary) {
            config(['laravel-ffmpeg.ffmpeg.binaries' => $binary]);
        }
    }

    /**
     * Dynamically adjust FFmpeg compression parameters
     * based on the file size. Falls back to the configured
     * parameters if the file size cannot be determined.
     *
     * @param Filesystem $disk
     * @param string $relativePath
     * @return list<string>
     */
    private function adaptiveCompressionArguments(Filesystem $disk, string $relativePath): array
    {
        try {
            $size = $disk->size($relativePath);
            $sizeMB = $size / 1024 / 1024;

            // Adaptive CRF scaling — larger videos get stronger compression
            $crf = match (true) {
                $sizeMB > 1000 => 36,
                $sizeMB > 500 => 34,
                $sizeMB > 200 => 32,
                default => 30,
            };

            // Apply additional scaling for very large videos
            $scale = $sizeMB > 300
                ? "scale=trunc((if(gte(iw\\,2)\\,iw/2\\,iw))/2)*2:trunc((if(gte(ih\\,2)\\,ih/2\\,ih))/2)*2"
                : null;

            // Build modified parameter list
            $preset = (string)Cfg::get('ffmpeg_preset', 'ffmpeg', 'ultrafast');
            $params = array_merge(['-preset', $preset, '-crf', (string)$crf], $this->configuredVideoArguments());

            if ($scale) {
                $vfIndex = array_search('-vf', $params, true);
                if ($vfIndex !== false) {
                    $params[$vfIndex + 1] = $scale;
                } else {
                    $params[] = '-vf';
                    $params[] = $scale;
                }
            }

            Log::info(
                sprintf(
                    'Adaptive compression applied for %s (%.1f MB, CRF=%d%s)',
                    $relativePath,
                    $sizeMB,
                    $crf,
                    $scale ? ', scaled ½' : ''
                ),
                [
                    'relative_path' => $relativePath,
                    'size_mb' => $sizeMB,
                    'crf' => $crf,
                    'scale_applied' => $scale !== null,
                ]
            );

            return $params;
        } catch (Throwable $e) {
            Log::error('Adaptive compression failed for ' . $relativePath . ': ' . $e->getMessage(), [
                'relative_path' => $relativePath,
                'exception' => $e,
            ]);

            return $this->ffmpegParams();
        }
    }


    /**
     * Get ffmpeg parameters from config.
     * @return list<string>
     */
    private function ffmpegParams(): array
    {
        $crf = (int)Cfg::get('ffmpeg_crf', 'ffmpeg', 28);
        $preset = (string)Cfg::get('ffmpeg_preset', 'ffmpeg', 'ultrafast');

        return array_merge(['-preset', $preset, '-crf', (string)$crf], $this->configuredVideoArguments());
    }

    /**
     * Get the additional video arguments from config as a flat list of CLI tokens.
     * @return list<string>
     */
    private function configuredVideoArguments(): array
    {
        return collect(Cfg::get('ffmpeg_video_args', 'ffmpeg', []))
            ->flatMap(function ($value, $key) {
                // numeric key → take the token as is
                if (is_int($key)) {
                    return [(string)$value];
                }
                // key/value → CLI flag with value, empty value → flag only
                return $value === '' ? [$key] : [$key, (string)$value];
            })
            ->values()
            ->all();
    }

    /**
     * Build the preview export for the given source and FFmpeg arguments.
     *
     * The arguments are a flat list of CLI tokens as stored in the FFmpeg config
     * (for example ['-preset', 'medium', '-crf', '30', '-vf', 'scale=...']).
     * Filters, preset and CRF map to the dedicated builder methods; all other
     * options are passed as output options, which laravel-ffmpeg validates.
     *
     * @param Filesystem $sourceDisk
     * @param string $relativePath
     * @param int $startSec
     * @param int|null $duration
     * @param list<string> $arguments
     * @return PendingExport
     */
    private function previewExport(
        Filesystem $sourceDisk,
        string $relativePath,
        int $startSec,
        ?int $duration,
        array $arguments
    ): PendingExport {
        $audioCodec = (string)Cfg::get('ffmpeg_audio_codec', 'ffmpeg', 'aac');
        $videoCodec = (string)Cfg::get('ffmpeg_video_codec', 'ffmpeg', 'libx264');

        // laravel-ffmpeg creates its workspace below this root, but not the root itself.
        if ($temporaryRoot = config('laravel-ffmpeg.temporary_files_root')) {
            File::ensureDirectoryExists($temporaryRoot);
        }

        $export = FFMpeg::disk($sourceDisk)
            ->open($relativePath)
            ->export()
            ->clip($startSec, duration: $duration)
            ->audio($audioCodec);

        $preset = null;
        $crf = null;
        $outputOptions = [];

        foreach ($this->argumentPairs($arguments) as [$flag, $value]) {
            if ($value !== null && in_array($flag, ['-vf', '-filter:v'], true)) {
                $export->videoFilter($value);
            } elseif ($value !== null && in_array($flag, ['-af', '-filter:a'], true)) {
                $export->audioFilter($value);
            } elseif ($value !== null && $flag === '-preset') {
                $preset = $value;
            } elseif ($value !== null && $flag === '-crf') {
                $crf = (float)$value;
            } else {
                array_push($outputOptions, ...($value === null ? [$flag] : [$flag, $value]));
            }
        }

        $export->video($videoCodec, crf: $crf, preset: $preset);

        if ($outputOptions !== []) {
            $export->outputOptions($outputOptions);
        }

        return $export;
    }

    /**
     * Split a flat list of CLI tokens into [flag, value] pairs.
     * A flag that is followed by another flag has no value.
     *
     * @param list<string> $arguments
     * @return list<array{0: string, 1: string|null}>
     */
    private function argumentPairs(array $arguments): array
    {
        $arguments = array_values(array_map('strval', $arguments));
        $pairs = [];

        for ($i = 0, $count = count($arguments); $i < $count; $i++) {
            $flag = $arguments[$i];
            $next = $arguments[$i + 1] ?? null;

            if ($next !== null && !str_starts_with($next, '-')) {
                $pairs[] = [$flag, $next];
                $i++;
                continue;
            }

            $pairs[] = [$flag, null];
        }

        return $pairs;
    }

    /**
     * Check if the given time range is valid.
     * @param int $start
     * @param int $end
     * @return bool
     */
    private function isValidRange(int $start, int $end): bool
    {
        return $start >= 0 && $end > $start;
    }
}
