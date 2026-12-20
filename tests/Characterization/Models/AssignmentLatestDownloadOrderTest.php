<?php

declare(strict_types=1);

namespace Tests\Characterization\Models;

use App\Models\Assignment;
use App\Models\Download;
use Tests\DatabaseTestCase;

/**
 * Pins how offers are sorted by their latest download, before the scopes of the offer model move into a
 * query builder (ADR 0022, ADR 0023).
 */
final class AssignmentLatestDownloadOrderTest extends DatabaseTestCase
{
    public function testSortsByTheLatestDownloadInBothDirectionsWithOneRowPerOffer(): void
    {
        $downloadedLongAgo = Assignment::factory()->create();
        Download::factory()->forAssignment($downloadedLongAgo)->at(now()->subDays(3))->create();
        $downloadedAgainToday = Assignment::factory()->create();
        Download::factory()->forAssignment($downloadedAgainToday)->at(now()->subDays(5))->create();
        Download::factory()->forAssignment($downloadedAgainToday)->at(now())->create();
        $downloadedYesterday = Assignment::factory()->create();
        Download::factory()->forAssignment($downloadedYesterday)->at(now()->subDay())->create();

        $this->assertSame(
            [$downloadedAgainToday->getKey(), $downloadedYesterday->getKey(), $downloadedLongAgo->getKey()],
            Assignment::query()->orderByLatestDownload()->pluck('id')->all()
        );
        $this->assertSame(
            [$downloadedLongAgo->getKey(), $downloadedYesterday->getKey(), $downloadedAgainToday->getKey()],
            Assignment::query()->orderByLatestDownload('asc')->pluck('id')->all()
        );
    }
}
