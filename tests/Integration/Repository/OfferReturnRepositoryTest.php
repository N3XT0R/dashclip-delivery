<?php

declare(strict_types=1);

namespace Tests\Integration\Repository;

use App\Enum\Offer\OfferReturnReasonEnum;
use App\Enum\StatusEnum;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\OfferReturn;
use App\Repository\OfferReturnRepository;
use App\Services\AssignmentService;
use Tests\DatabaseTestCase;

final class OfferReturnRepositoryTest extends DatabaseTestCase
{
    public function testEveryReturnKeepsTheReasonOfItsRound(): void
    {
        $offer = Assignment::factory()->create(['status' => StatusEnum::NOTIFIED->value, 'expires_at' => now()->addDay()]);
        $service = $this->app->make(AssignmentService::class);

        self::assertTrue($service->returnAssignment($offer, null, OfferReturnReasonEnum::TECHNICAL_QUALITY));
        $offer->forceFill(['status' => StatusEnum::NOTIFIED->value, 'offer_round' => 2])->save();
        self::assertTrue($service->returnAssignment($offer));

        self::assertTrue(OfferReturn::query()->first()->channel->is($offer->channel));
        self::assertSame(
            [[1, OfferReturnReasonEnum::TECHNICAL_QUALITY], [2, null]],
            OfferReturn::query()->orderBy('id')->get()->map(fn (OfferReturn $return): array => [$return->offer_round, $return->reason])->all(),
        );
    }

    public function testSummarisesTheReturnsOfThePeriodByChannelAndReason(): void
    {
        $harbour = Channel::factory()->create(['name' => 'Harbour']);
        $offer = Assignment::factory()->for($harbour)->create();
        OfferReturn::factory()->count(2)->for($offer)->create(['reason' => OfferReturnReasonEnum::OFF_TOPIC]);
        OfferReturn::factory()->for($offer)->withoutReason()->create();
        OfferReturn::factory()->for($offer)->create(['created_at' => now()->subWeeks(5)]);

        $summary = $this->app->make(OfferReturnRepository::class)->summarySince(now()->subWeeks(4));

        self::assertSame(
            [['Harbour', 'off_topic', 2], ['Harbour', null, 1]],
            $summary->map(fn (object $row): array => [$row->channel, $row->reason, (int) $row->returns])->all(),
        );
    }
}
