<?php

declare(strict_types=1);

namespace App\DTO;

use App\DTO\Channel\ChannelInterestDto;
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
     * @param array<int, ChannelInterestDto> $interests interest profiles by channel id
     * @param array<int, int> $matched videos offered because of a preferred category, by channel id
     * @param array<int, int> $excluded videos held back from a channel by its profile, by channel id
     */
    public function __construct(
        public Collection $channels,
        public array $quota,
        public array $offers = [],
        public Randomizer $randomizer = new Randomizer(),
        public array $interests = [],
        public array $matched = [],
        public array $excluded = [],
    ) {
    }

    /** A channel without a profile takes everything and prefers nothing. */
    public function interestOf(Channel $channel): ChannelInterestDto
    {
        return $this->interests[$channel->getKey()] ?? new ChannelInterestDto();
    }
}
