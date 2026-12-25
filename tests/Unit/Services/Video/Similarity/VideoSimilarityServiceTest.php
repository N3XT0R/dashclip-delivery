<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Video\Similarity;

use App\Services\Video\Similarity\VideoSimilarityService;
use Tests\TestCase;

final class VideoSimilarityServiceTest extends TestCase
{
    private VideoSimilarityService $similarity;

    protected function setUp(): void
    {
        parent::setUp();
        $this->similarity = new VideoSimilarityService();
    }

    public function testDistanceCountsDifferentBits(): void
    {
        $this->assertSame(0, $this->similarity->distance('0f0f0f0f0f0f0f0f', '0f0f0f0f0f0f0f0f'));
        $this->assertSame(64, $this->similarity->distance('0000000000000000', 'ffffffffffffffff'));
        $this->assertSame(3, $this->similarity->distance('0f0f0f0f0f0f0f0f', '0f0f0f0f0f0f0f08'));
    }

    public function testIdenticalAndSlightlyChangedFootageMatchCompletely(): void
    {
        $frames = $this->frames(12, 1);
        $changed = array_map(fn (string $hash): string => $this->flipBits($hash, 4), $frames);

        $this->assertSame(1.0, $this->similarity->score($frames, $frames));
        $this->assertSame(1.0, $this->similarity->score($frames, $changed));
    }

    public function testTrimmedCopyMatchesAtItsOffset(): void
    {
        $frames = $this->frames(20, 1);

        $this->assertSame(1.0, $this->similarity->score($frames, array_slice($frames, 7, 6)));
        $this->assertSame(1.0, $this->similarity->score(array_slice($frames, 3, 8), $frames));
    }

    public function testOtherFootageDoesNotMatch(): void
    {
        $this->assertSame(0.0, $this->similarity->score($this->frames(12, 1), $this->frames(12, 99)));
    }

    public function testPartlyMatchingFootageGetsItsShare(): void
    {
        $frames = $this->frames(10, 1);
        $half = [...array_slice($frames, 0, 5), ...array_slice($this->frames(10, 99), 0, 5)];

        $this->assertSame(0.5, $this->similarity->score($frames, $half));
    }

    public function testFlatFramesAndTooShortFingerprintsSayNothing(): void
    {
        $black = array_fill(0, 10, '0000000000000000');
        $white = array_fill(0, 10, 'ffffffffffffffff');

        $this->assertSame(0.0, $this->similarity->score($black, $black));
        $this->assertSame(0.0, $this->similarity->score($white, $white));
        $this->assertSame(0.0, $this->similarity->score(array_slice($this->frames(5, 1), 0, 2), $this->frames(5, 1)));
        $this->assertSame(0.0, $this->similarity->score([], $this->frames(5, 1)));
    }

    /**
     * Deterministic hashes with about half the bits set, far apart from each other.
     *
     * @return list<string>
     */
    private function frames(int $count, int $seed): array
    {
        return array_map(
            static fn (int $index): string => substr(hash('sha256', $seed.'-'.$index), 0, 16),
            range(1, $count)
        );
    }

    private function flipBits(string $hash, int $bits): string
    {
        $value = hex2bin($hash);
        for ($bit = 0; $bit < $bits; $bit++) {
            $value[$bit] = chr(ord($value[$bit]) ^ 1);
        }

        return bin2hex($value);
    }
}
