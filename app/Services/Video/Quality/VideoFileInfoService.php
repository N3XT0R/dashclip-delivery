<?php

declare(strict_types=1);

namespace App\Services\Video\Quality;

use App\DTO\Video\VideoFileInfoDto;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;

/**
 * Reads resolution, frame rate and length from the header of a video file.
 */
final readonly class VideoFileInfoService
{
    private const int TIMEOUT_SECONDS = 15;

    /**
     * @param string $absolutePath local path of the video file
     * @return VideoFileInfoDto|null null when the file has no readable video stream
     */
    public function read(string $absolutePath): ?VideoFileInfoDto
    {
        $facts = json_decode($this->probe($absolutePath)?->output() ?? '', true);
        $stream = $facts['streams'][0] ?? null;
        $width = (int) ($stream['width'] ?? 0);
        $height = (int) ($stream['height'] ?? 0);

        if ($width < 1 || $height < 1) {
            return null;
        }

        $isTurned = abs((int) ($stream['side_data_list'][0]['rotation'] ?? 0)) % 180 === 90;

        return new VideoFileInfoDto(
            $isTurned ? $height : $width,
            $isTurned ? $width : $height,
            $this->framesPerSecond((string) ($stream['avg_frame_rate'] ?? '')),
            isset($facts['format']['duration']) ? (float) $facts['format']['duration'] : null,
        );
    }

    private function probe(string $absolutePath): ?ProcessResult
    {
        try {
            return Process::timeout(self::TIMEOUT_SECONDS)->run([
                (string) config('laravel-ffmpeg.ffprobe.binaries', 'ffprobe'),
                '-v', 'error',
                '-select_streams', 'v:0',
                '-show_entries', 'stream=width,height,avg_frame_rate:stream_side_data=rotation:format=duration',
                '-of', 'json',
                $absolutePath,
            ]);
        } catch (ProcessTimedOutException) {
            return null;
        }
    }

    /** Turns a fraction such as 30000/1001 into frames per second. */
    private function framesPerSecond(string $rate): ?float
    {
        [$frames, $seconds] = array_map(floatval(...), explode('/', $rate . '/1'));

        return $frames > 0 && $seconds > 0 ? round($frames / $seconds, 2) : null;
    }
}
