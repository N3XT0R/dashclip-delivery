<?php

declare(strict_types=1);

namespace Tests\Feature\Standard\Pages\MyOffers;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Enum\StatusEnum;
use App\Enum\Users\RoleEnum;
use App\Filament\Standard\Pages\MyOffers;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\EventCategory;
use App\Models\OfferWatchlistEntry;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\DatabaseTestCase;

final class OfferFiltersTest extends DatabaseTestCase
{
    private Channel $channel;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 12:00:00');
        config()->set('auth.defaults.guard', GuardEnum::STANDARD->value);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);

        $operator = User::factory()->create();
        Role::findOrCreate(RoleEnum::CHANNEL_OPERATOR->value, GuardEnum::STANDARD->value);
        $operator->syncRoles([RoleEnum::CHANNEL_OPERATOR->value]);
        $team = $this->app->make(TeamRepository::class)->createOwnTeamForUser($operator);
        $this->channel = Channel::factory()->create();
        $this->channel->channelUsers()->attach($operator, ['is_user_verified' => true]);
        Filament::setTenant($team, true);
        Filament::auth()->login($operator);
        $this->actingAs($operator, GuardEnum::STANDARD->value);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testDurationFilterKeepsClipsWithinTheRange(): void
    {
        $short = $this->offer(clip: ['start_sec' => 0, 'end_sec' => 20]);
        $long = $this->offer(clip: ['start_sec' => 10, 'end_sec' => 130]);

        $this->page()
            ->filterTable('duration', ['min' => 60, 'max' => 180])
            ->assertCanSeeTableRecords([$long])
            ->assertCanNotSeeTableRecords([$short])
            ->assertSee(
                __('my_offers.table.filters.duration_min') . ': 60 ' . __('my_offers.table.filters.units.seconds')
            );
    }

    public function testCategoryFilterCombinesWithTheOtherFilters(): void
    {
        $this->app->setLocale('de');
        $wildlife = EventCategory::query()->where('slug', 'wildlife')->sole();
        $weather = EventCategory::query()->where('slug', 'severe-weather')->sole();
        $deer = $this->offer(clip: ['start_sec' => 0, 'end_sec' => 20]);
        $boar = $this->offer(clip: ['start_sec' => 0, 'end_sec' => 90]);
        $hail = $this->offer(clip: ['start_sec' => 0, 'end_sec' => 90]);
        $plain = $this->offer(clip: ['start_sec' => 0, 'end_sec' => 90]);
        $deer->video->clips->first()?->categories()->attach($wildlife);
        $boar->video->clips->first()?->categories()->attach($wildlife);
        $hail->video->clips->first()?->categories()->attach($weather);

        $this->page()
            ->assertCanSeeTableRecords([$deer, $boar, $hail, $plain])
            ->assertSee(['Wildwechsel', 'Unwetter'])
            ->filterTable('categories', [$wildlife->getKey(), $weather->getKey()])
            ->assertCanSeeTableRecords([$deer, $boar, $hail])
            ->assertCanNotSeeTableRecords([$plain])
            ->filterTable('duration', ['min' => 60])
            ->filterTable('categories', [$wildlife->getKey()])
            ->assertCanSeeTableRecords([$boar])
            ->assertCanNotSeeTableRecords([$deer, $hail, $plain]);
    }

    public function testSizeFilterComparesMegabytes(): void
    {
        $small = $this->offer(video: ['bytes' => 1024 * 1024]);
        $large = $this->offer(video: ['bytes' => 50 * 1024 * 1024]);

        $this->page()
            ->filterTable('size', ['min' => 10])
            ->assertCanSeeTableRecords([$large])
            ->assertCanNotSeeTableRecords([$small]);
    }

    public function testUploaderFilterSuggestsOnlyUploadersOfTheOwnChannel(): void
    {
        $dora = User::factory()->create(['submitted_name' => 'Dashcam Dora']);
        $rita = User::factory()->create(['submitted_name' => 'Road Rita']);
        $doraOffer = $this->offer(uploader: $dora);
        $ritaOffer = $this->offer(uploader: $rita);
        $stranger = User::factory()->create(['submitted_name' => 'Foreign Fred']);
        Assignment::factory()->forVideo(Video::factory()->withClips(1, $stranger)->create())->create();

        $page = $this->page();
        $options = $page->instance()->getTable()->getFilter('uploader')->getOptions();

        self::assertSame([$dora->getKey() => 'Dashcam Dora', $rita->getKey() => 'Road Rita'], $options);
        $page->filterTable('uploader', $dora->getKey())
            ->assertCanSeeTableRecords([$doraOffer])
            ->assertCanNotSeeTableRecords([$ritaOffer]);
    }

    public function testOfferedAtFilterIncludesBothDays(): void
    {
        $before = $this->offer(offeredAt: '2026-12-01 09:00:00');
        $inside = $this->offer(offeredAt: '2026-12-05 23:00:00');
        $last = $this->offer(offeredAt: '2026-12-10 08:00:00');

        $this->page()
            ->filterTable('offered_at', ['from' => '2026-12-05', 'until' => '2026-12-10'])
            ->assertCanSeeTableRecords([$inside, $last])
            ->assertCanNotSeeTableRecords([$before]);
    }

    public function testNoteFilterCombinesWithOtherFiltersAndCanBeReset(): void
    {
        $match = $this->offer(video: ['bytes' => 50 * 1024 * 1024], note: 'Great for the winter compilation');
        $smallMatch = $this->offer(video: ['bytes' => 1024 * 1024], note: 'winter, but tiny');
        $other = $this->offer(video: ['bytes' => 50 * 1024 * 1024], note: 'summer');

        $this->page()
            ->filterTable('note', ['text' => 'winter'])
            ->filterTable('size', ['min' => 10])
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$smallMatch, $other])
            ->removeTableFilter('size')
            ->assertCanSeeTableRecords([$match, $smallMatch])
            ->assertCanNotSeeTableRecords([$other])
            ->resetTableFilters()
            ->assertCanSeeTableRecords([$match, $smallMatch, $other]);
    }

    public function testFiltersStayActiveWhenSwitchingTheStatusTab(): void
    {
        $expiredLarge = $this->offer(video: ['bytes' => 50 * 1024 * 1024], status: StatusEnum::EXPIRED);
        $expiredSmall = $this->offer(video: ['bytes' => 1024 * 1024], status: StatusEnum::EXPIRED);

        $this->page()
            ->filterTable('size', ['min' => 10])
            ->set('activeTab', 'expired')
            ->assertCanSeeTableRecords([$expiredLarge])
            ->assertCanNotSeeTableRecords([$expiredSmall]);
    }

    public function testOffersCanBeMarkedAndTheWatchlistShowsOnlyAvailableOnes(): void
    {
        $marked = $this->offer();
        $other = $this->offer();
        $expired = $this->offer(status: StatusEnum::EXPIRED);
        OfferWatchlistEntry::factory()->forAssignment($expired)->create();

        $this->page()
            ->assertTableActionHasLabel('toggle_watchlist', __('my_offers.table.actions.watchlist_add'), $marked)
            ->callTableAction('toggle_watchlist', $marked)
            ->assertTableActionHasLabel('toggle_watchlist', __('my_offers.table.actions.watchlist_remove'), $marked)
            ->assertTableActionHasIcon('toggle_watchlist', 'heroicon-s-star', $marked)
            ->filterTable('watchlist')
            ->assertCanSeeTableRecords([$marked])
            ->assertCanNotSeeTableRecords([$other])
            ->set('activeTab', 'expired')
            ->assertCanNotSeeTableRecords([$expired]);

        $this->assertDatabaseHas('offer_watchlist_entries', ['assignment_id' => $marked->getKey()]);
    }

    public function testTheWatchlistActionIsOnlyOfferedForAvailableOffers(): void
    {
        $expired = $this->offer(status: StatusEnum::EXPIRED);

        $this->page()
            ->set('activeTab', 'expired')
            ->assertTableActionHidden('toggle_watchlist', $expired);
    }

    public function testRemovingTheMarkTakesTheOfferOffTheWatchlist(): void
    {
        $offer = $this->offer();
        OfferWatchlistEntry::factory()->forAssignment($offer)->create();

        $this->page()
            ->filterTable('watchlist')
            ->assertCanSeeTableRecords([$offer])
            ->callTableAction('toggle_watchlist', $offer)
            ->assertCanNotSeeTableRecords([$offer]);
    }

    private function page(): Testable
    {
        return Livewire::test(MyOffers::class);
    }

    /**
     * @param array<string, mixed> $video
     * @param array<string, mixed> $clip
     */
    private function offer(
        array $video = [],
        array $clip = [],
        ?User $uploader = null,
        ?string $note = null,
        ?string $offeredAt = null,
        StatusEnum $status = StatusEnum::QUEUED,
    ): Assignment {
        $model = Video::factory()->create($video);
        Clip::factory()->forVideo($model)->create(array_merge(
            ['user_id' => ($uploader ?? User::factory()->create())->getKey()],
            $clip,
        ));

        return Assignment::factory()->forChannel($this->channel)->forVideo($model)->create(array_filter([
            'status' => $status->value,
            'note' => $note,
            'created_at' => $offeredAt,
            'expires_at' => $status === StatusEnum::EXPIRED ? now()->subDay() : now()->addWeek(),
        ], static fn (mixed $value): bool => $value !== null));
    }
}
