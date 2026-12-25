<?php

declare(strict_types=1);

namespace Tests\Characterization\Filament\Standard\Pages\MyOffers\Table;

use App\Enum\StatusEnum;
use App\Filament\Standard\Pages\MyOffers;
use App\Filament\Standard\Pages\MyOffers\Table\Columns;
use App\Models\Assignment;
use App\Models\Download;
use Tests\DatabaseTestCase;

/**
 * Pins column texts for offers the list rarely shows: one that already has a download while it is
 * still offered, and one whose deadline passed while the page was open.
 */
final class ColumnsTest extends DatabaseTestCase
{
    public function testOfferedOfferWithADownloadIsShownAsDownloaded(): void
    {
        $offer = Assignment::factory()->create(['status' => StatusEnum::NOTIFIED->value]);
        Download::factory()->forAssignment($offer)->create();

        $column = app(Columns::class)->status($this->availablePage())->record($offer->load('downloads'));

        self::assertSame(__('my_offers.table.status_badges.downloaded'), $column->formatState($offer->status));
        self::assertSame('success', $column->getColor($offer->status));
    }

    public function testDeadlinePassedWhileThePageWasOpenReadsAsExpired(): void
    {
        $offer = Assignment::factory()->create(['expires_at' => now()->subDays(2)]);

        $column = app(Columns::class)->expiresAt($this->availablePage())->record($offer);

        self::assertSame(trans('common.expired'), $column->getDescriptionBelow());
    }

    private function availablePage(): MyOffers
    {
        $page = new MyOffers();
        $page->activeTab = 'available';

        return $page;
    }
}
