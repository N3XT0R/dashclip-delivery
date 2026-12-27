<?php

declare(strict_types=1);

namespace App\DTO;

use App\Models\Channel;
use Illuminate\Support\Collection;
use Random\Randomizer;

class ChannelPoolDto
{
    /**
     * @param Collection<int, Channel> $channels every channel once
     * @param array<int, int> $quota remaining places by channel id
     * @param array<int, int> $offers offers made this week by channel id, continued during the run
     * @param Randomizer $randomizer source of the channel draws of this run
     */
    public function __construct(
        public Collection $channels,
        public array $quota,
        public array $offers = [],
        public Randomizer $randomizer = new Randomizer(),
    ) {
    }
}
