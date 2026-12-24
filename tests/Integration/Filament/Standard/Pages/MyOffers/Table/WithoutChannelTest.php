<?php

declare(strict_types=1);

namespace Tests\Integration\Filament\Standard\Pages\MyOffers\Table;

use App\Filament\Standard\Pages\MyOffers\Table\AssignmentTable;
use App\Filament\Standard\Pages\MyOffers\Table\Filters;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Video;
use Tests\DatabaseTestCase;

/**
 * Without a channel the offer table neither lists offers nor suggests uploaders of any channel.
 */
final class WithoutChannelTest extends DatabaseTestCase
{
    public function testNoOffersAreListed(): void
    {
        Assignment::factory()->create();

        self::assertSame(0, $this->app->make(AssignmentTable::class)->baseQuery(null)->count());
    }

    public function testNoUploadersAreSuggested(): void
    {
        $uploader = User::factory()->create(['submitted_name' => 'Dashcam Dora']);
        Assignment::factory()->forVideo(Video::factory()->withClips(1, $uploader)->create())->create();

        self::assertSame([], $this->app->make(Filters::class)->uploader(null)->getOptions());
    }
}
