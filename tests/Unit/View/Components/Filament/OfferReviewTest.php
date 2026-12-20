<?php

declare(strict_types=1);

namespace Tests\Unit\View\Components\Filament;

use App\Models\Assignment;
use App\View\Components\Filament\OfferReview;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

final class OfferReviewTest extends TestCase
{
    public function testTheReviewStartsOnTheCurrentPageAndClampsAfterAnOfferDisappears(): void
    {
        $offer = new Assignment();
        $offers = new LengthAwarePaginator([$offer], 26, 25, 2);
        $closed = new OfferReview($offers, null);
        self::assertTrue($closed->shouldRender());
        self::assertNull($closed->render()->getData()['offer']);

        $view = new OfferReview($offers, 1)->render();

        self::assertSame('components.filament.offer-review', $view->name());
        self::assertSame(['offer' => $offer, 'position' => 26, 'total' => 26], $view->getData());
    }

    public function testNoMatchingOffersHideTheReviewer(): void
    {
        $review = new OfferReview(new LengthAwarePaginator([], 0, 25), null);

        self::assertFalse($review->shouldRender());
    }
}
