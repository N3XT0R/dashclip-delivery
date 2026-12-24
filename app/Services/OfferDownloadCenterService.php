<?php

declare(strict_types=1);

namespace App\Services;

use App\Repository\OfferDownloadRepository;
use Filament\Actions\Exports\Models\Export;

final readonly class OfferDownloadCenterService
{
    public function __construct(
        private OfferExportFileService $files,
        private OfferDownloadRepository $downloads,
    ) {
    }

    /**
     * Resolve the state of a ZIP independently of the hourly file cleanup.
     *
     * @return 'expired'|'preparing'|'failed'|'ready'|'partial'
     */
    public function status(Export $export): string
    {
        if ($export->created_at->lte(now()->subDay())) {
            return 'expired';
        }
        if ($export->completed_at === null) {
            return 'preparing';
        }
        if ($export->successful_rows === 0) {
            return 'failed';
        }
        if (!once(fn (): bool => $this->files->hasZip($export))) {
            return 'expired';
        }

        return $export->getFailedRowsCount() > 0 ? 'partial' : 'ready';
    }

    /** Only an existing archive with at least one packed video offers download and content actions. */
    public function canDownload(Export $export): bool
    {
        return in_array($this->status($export), ['ready', 'partial'], true);
    }

    /**
     * Compare the exact archive manifest with the original request when opening the contents dialog.
     *
     * @return array{packed: list<string>, skipped: list<string>}
     */
    public function contents(Export $export): array
    {
        $titles = $this->downloads->titles($export);
        $packed = array_flip($this->files->packedIds($export));
        $contents = ['packed' => [], 'skipped' => []];

        foreach ($export->offer_assignment_ids as $id) {
            $group = isset($packed[$id]) ? 'packed' : 'skipped';
            $contents[$group][] = $titles[$id] ?? __('download_center.removed');
        }

        return $contents;
    }
}
