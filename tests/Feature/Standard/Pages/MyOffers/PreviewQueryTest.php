<?php

declare(strict_types=1);

namespace Tests\Feature\Standard\Pages\MyOffers;

use App\Filament\Standard\Pages\MyOffers\Table\AssignmentTable;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Clip;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

final class PreviewQueryTest extends DatabaseTestCase
{
    /** @return array<string, array{int}> */
    public static function pageSizes(): array
    {
        return ['single offer' => [1], 'full page' => [25]];
    }

    #[DataProvider('pageSizes')]
    public function testPreloadedOffersRenderWithoutAdditionalQueries(int $size): void
    {
        $channel = Channel::factory()->create();
        $offers = Assignment::factory()->forChannel($channel)->count($size)->create();
        foreach ($offers as $offer) {
            Clip::factory()->forVideo($offer->video)->create(['preview_path' => 'preview.mp4']);
        }

        $records = $this->app->make(AssignmentTable::class)->baseQuery($channel)->get();
        self::assertCount($size, $records);
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            foreach ($records as $record) {
                $html = view('filament.forms.components.video-preview', ['record' => $record])->render();
                self::assertStringContainsString('preview.mp4', $html);
            }

            self::assertCount(0, DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
        }
    }
}
