<?php

declare(strict_types=1);

namespace App\Services\Video\Similarity;

use App\Exceptions\Video\VideoFingerprintException;
use Illuminate\Support\Facades\Process;

/**
 * Builds a perceptual fingerprint of a video: one frame per second, shrunk to 9x8 grey
 * pixels, turned into a 64-bit difference hash. Re-encoding, resizing and small colour changes
 * barely change these hashes, other footage changes them a lot.
 */
class VideoFingerprintService
{
    public const int FRAME_INTERVAL_SECONDS = 1;
    public const int MAX_FRAMES = 180;
    public const int TIMEOUT_SECONDS = 300;

    private const int WIDTH = 9;
    private const int HEIGHT = 8;

    /**
     * @param string $absolutePath local path of the video file
     * @return list<string> one 16 character hex hash per sampled frame
     * @throws VideoFingerprintException when the frames cannot be read
     */
    public function fingerprint(string $absolutePath): array
    {
        $result = Process::timeout(self::TIMEOUT_SECONDS)->run([
            (string) config('laravel-ffmpeg.ffmpeg.binaries', 'ffmpeg'),
            '-v', 'error',
            '-nostdin',
            '-i', $absolutePath,
            '-an',
            '-vf', sprintf('fps=1/%d,scale=%d:%d:flags=area,format=gray', self::FRAME_INTERVAL_SECONDS, self::WIDTH, self::HEIGHT),
            '-frames:v', (string) self::MAX_FRAMES,
            '-f', 'rawvideo',
            'pipe:1',
        ]);

        if ($result->failed()) {
            throw new VideoFingerprintException('Frames could not be read: '.trim($result->errorOutput()));
        }

        $frames = $this->hashFrames($result->output());
        if ($frames === []) {
            throw new VideoFingerprintException('The video has no readable frames.');
        }

        return $frames;
    }

    /**
     * Turns raw 9x8 grey frames into difference hashes: bit set where a pixel is darker than its
     * right neighbour.
     *
     * @param string $raw concatenated frames, 72 bytes each
     * @return list<string>
     */
    public function hashFrames(string $raw): array
    {
        $frameSize = self::WIDTH * self::HEIGHT;
        $hashes = [];

        foreach (str_split($raw, $frameSize) as $frame) {
            if (strlen($frame) !== $frameSize) {
                continue;
            }

            $bytes = '';
            for ($row = 0; $row < self::HEIGHT; $row++) {
                $byte = 0;
                for ($column = 0; $column < self::WIDTH - 1; $column++) {
                    $offset = $row * self::WIDTH + $column;
                    $byte = ($byte << 1) | (ord($frame[$offset]) < ord($frame[$offset + 1]) ? 1 : 0);
                }
                $bytes .= chr($byte);
            }
            $hashes[] = bin2hex($bytes);
        }

        return $hashes;
    }
}
