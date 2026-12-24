<?php

declare(strict_types=1);

namespace Tests\Feature\Performance;

use App\Enum\Guard\GuardEnum;
use App\Enum\StatusEnum;
use App\Enum\Users\RoleEnum;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\User;
use App\Models\Video;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\URL;
use Laravel\Passport\Passport;
use Tests\DatabaseTestCase;
use Tests\Support\AssertsQueryCountTrait;

/**
 * Lists outside the portal panels keep a constant number of queries per page.
 */
final class ListQueryCountTest extends DatabaseTestCase
{
    use AssertsQueryCountTrait;

    /**
     * Signed in, so the page skips download tracking: an anonymous visit saves one download token per
     * offer, which is intended work and reads the saved row back.
     */
    public function testPublicOfferPage(): void
    {
        $this->actingAs(User::factory()->create(), Filament::getDefaultPanel()->getAuthGuard());
        $batch = Batch::factory()->state(['type' => 'assign'])->create();
        $channel = Channel::factory()->create();
        $url = URL::signedRoute('offer.show', ['batch' => $batch, 'channel' => $channel]);

        $this->assertQueryCountDoesNotGrow(
            'public offer page',
            function (int $rows) use ($batch, $channel): void {
                foreach (Video::factory()->count($rows)->create() as $video) {
                    Clip::factory()->forVideo($video)->create(['preview_path' => 'preview.mp4']);
                    Assignment::factory()->for($batch, 'batch')->forChannel($channel)->forVideo($video)
                        ->create(['status' => StatusEnum::QUEUED->value]);
                }
            },
            fn () => $this->get($url)->assertOk(),
        );
    }

    public function testOfferApiIndex(): void
    {
        $user = User::factory()->withOwnTeam()->standard()
            ->withRole(RoleEnum::CHANNEL_OPERATOR, GuardEnum::STANDARD->value)->create();
        $channel = Channel::factory()->create();
        $channel->channelUsers()->attach($user->getKey(), ['is_user_verified' => true]);
        Passport::actingAs($user, ['offers:read']);

        $this->assertQueryCountDoesNotGrow(
            'offer API index',
            static function (int $rows) use ($channel): void {
                foreach (Video::factory()->count($rows)->create() as $video) {
                    Clip::factory()->forVideo($video)->create();
                    Assignment::factory()->forChannel($channel)->forVideo($video)->create();
                }
            },
            fn () => $this->getJson('/api/v1/offers')->assertOk(),
        );
    }

    public function testVideoApiIndex(): void
    {
        $user = User::factory()->withOwnTeam()->standard()->create();
        Passport::actingAs($user, ['videos:read']);

        $this->assertQueryCountDoesNotGrow(
            'video API index',
            static fn (int $rows) => Video::factory()->count($rows)->withClips(1, $user)->create(),
            fn () => $this->getJson('/api/v1/videos')->assertOk(),
        );
    }
}
