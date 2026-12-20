<?php

declare(strict_types=1);

namespace App\View\Components\Filament;

use App\Models\Assignment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class OfferReview extends Component
{
    /**
     * @param LengthAwarePaginator<int, Assignment> $offers The current table page including search and sort.
     */
    public function __construct(
        private readonly LengthAwarePaginator $offers,
        private readonly ?int $index,
    ) {
    }

    /**
     * Hide the review controls when no offers match.
     */
    public function shouldRender(): bool
    {
        return $this->offers->count() > 0;
    }

    /**
     * Keep the current position valid when a return removes the last item on the page.
     */
    public function render(): View
    {
        $index = min($this->index ?? 0, $this->offers->count() - 1);

        return view('components.filament.offer-review', [
            'offer' => $this->index === null ? null : $this->offers->items()[$index],
            'position' => $this->offers->firstItem() + $index,
            'total' => $this->offers->total(),
        ]);
    }
}
