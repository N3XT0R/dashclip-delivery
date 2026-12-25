<?php

declare(strict_types=1);

namespace App\Services\Video\Similarity;

/**
 * Compares two fingerprints. The shorter one is slid along the longer one, so a trimmed copy
 * still matches; the score is the share of overlapping frames whose hashes are close.
 */
class VideoSimilarityService
{
    /** Hashes this many bits apart or closer count as the same picture. */
    public const int MAX_FRAME_DISTANCE = 10;

    /** At least this many informative frames must overlap before a score counts. */
    public const int MIN_OVERLAP = 3;

    /** Frames of the shorter video tried first; without any close partner there is no match. */
    private const int PROBE_FRAMES = 5;

    /** Frames with so few or so many set bits are nearly flat (black, white, fog) and say nothing. */
    private const int FLAT_FRAME_BITS = 3;

    /** @var array<int, int> */
    private array $bitCounts = [];

    public function __construct()
    {
        for ($value = 0; $value < 256; $value++) {
            $this->bitCounts[$value] = substr_count(decbin($value), '1');
        }
    }

    /**
     * @param list<string> $first hex frame hashes
     * @param list<string> $second hex frame hashes
     * @return float between 0 and 1
     */
    public function score(array $first, array $second): float
    {
        $a = $this->informative($first);
        $b = $this->informative($second);
        if (!$this->probesFindPartners($a, $b)) {
            return 0.0;
        }

        $best = 0.0;

        for ($offset = -(count($b) - 1); $offset < count($a); $offset++) {
            $best = max($best, $this->scoreAt($a, $b, $offset));
        }

        return round($best, 3);
    }

    public function distance(string $firstHex, string $secondHex): int
    {
        $xor = hex2bin($firstHex) ^ hex2bin($secondHex);
        $bits = 0;
        foreach (str_split($xor) as $byte) {
            $bits += $this->bitCounts[ord($byte)];
        }

        return $bits;
    }

    /**
     * @param list<string|null> $a
     * @param list<string|null> $b
     */
    private function scoreAt(array $a, array $b, int $offset): float
    {
        $overlap = 0;
        $close = 0;

        foreach ($a as $index => $hash) {
            $other = $b[$index - $offset] ?? null;
            if ($hash === null || $other === null) {
                continue;
            }

            $overlap++;
            $close += $this->distance($hash, $other) <= self::MAX_FRAME_DISTANCE ? 1 : 0;
        }

        return $overlap >= self::MIN_OVERLAP ? $close / $overlap : 0.0;
    }

    /**
     * Cheap pre-check: a few evenly spread frames of the shorter video must find a close frame
     * somewhere in the longer one, otherwise the full comparison is skipped.
     *
     * @param list<string|null> $a
     * @param list<string|null> $b
     */
    private function probesFindPartners(array $a, array $b): bool
    {
        [$shorter, $longer] = count(array_filter($a)) <= count(array_filter($b)) ? [$a, $b] : [$b, $a];
        $probes = array_values(array_filter($shorter));
        $longer = array_values(array_filter($longer));
        if (count($probes) < self::MIN_OVERLAP || count($longer) < self::MIN_OVERLAP) {
            return false;
        }

        $step = max(1, intdiv(count($probes), self::PROBE_FRAMES));
        for ($index = 0; $index < count($probes); $index += $step) {
            foreach ($longer as $candidate) {
                if ($this->distance($probes[$index], $candidate) <= self::MAX_FRAME_DISTANCE) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Keeps the positions of the frames, but blanks out flat ones.
     *
     * @param list<string> $hashes
     * @return list<string|null>
     */
    private function informative(array $hashes): array
    {
        return array_map(function (string $hash): ?string {
            $bits = $this->distance($hash, '0000000000000000');

            return $bits <= self::FLAT_FRAME_BITS || $bits >= 64 - self::FLAT_FRAME_BITS ? null : $hash;
        }, $hashes);
    }
}
