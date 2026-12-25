<?php

declare(strict_types=1);

namespace Tests\Feature\Standard\Pages\MyOffers;

use App\Application\Assignment\AddOfferTeamNote;
use App\Application\Assignment\ToggleOfferWatchlist;
use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Enum\StatusEnum;
use App\Enum\Users\RoleEnum;
use App\Exceptions\Offer\OfferTeamAccessDeniedException;
use App\Filament\Standard\Pages\MyOffers;
use App\Filament\Standard\Pages\MyOffers\Table\TeamNotesActionFactory;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\OfferTeamNote;
use App\Models\User;
use App\Repository\ChannelRepository;
use App\Repository\OfferTeamNoteRepository;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\DatabaseTestCase;

final class TeamNotesActionTest extends DatabaseTestCase
{
    private Channel $channel;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('auth.defaults.guard', GuardEnum::STANDARD->value);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        $this->user = User::factory()->create(['name' => 'Editor Erika']);
        Role::findOrCreate(RoleEnum::CHANNEL_OPERATOR->value, GuardEnum::STANDARD->value);
        $this->user->syncRoles([RoleEnum::CHANNEL_OPERATOR->value]);
        $team = $this->app->make(TeamRepository::class)->createOwnTeamForUser($this->user);
        $this->channel = Channel::factory()->create();
        $this->channel->channelUsers()->attach($this->user, ['is_user_verified' => true]);
        Filament::setTenant($team, true);
        Filament::auth()->login($this->user);
        $this->actingAs($this->user, GuardEnum::STANDARD->value);
    }

    public function testMemberAddsACommentWithRating(): void
    {
        $offer = $this->availableOffer();

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'available')
            ->callTableAction('team_notes', $offer, ['body' => 'Strong opener', 'rating' => '5'])
            ->assertHasNoTableActionErrors();

        $note = OfferTeamNote::query()->sole();
        $this->assertSame('Strong opener', $note->body);
        $this->assertSame(5, $note->rating);
        $this->assertTrue($note->user->is($this->user));
        $this->assertSame(StatusEnum::NOTIFIED->value, $offer->fresh()->status);
    }

    public function testEmptyNoteShowsAFieldError(): void
    {
        $offer = $this->availableOffer();

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'available')
            ->callTableAction('team_notes', $offer, ['body' => '', 'rating' => null])
            ->assertHasTableActionErrors(['body']);

        $this->assertDatabaseCount('offer_team_notes', 0);
    }

    public function testRefusedAccessIsReportedInsteadOfSaved(): void
    {
        $offer = $this->availableOffer();
        $this->app->instance(AddOfferTeamNote::class, new readonly class (
            $this->app->make(OfferTeamNoteRepository::class),
            $this->app->make(ChannelRepository::class),
        ) extends AddOfferTeamNote {
            public function handle(Assignment $assignment, User $author, ?string $body, ?int $rating): OfferTeamNote
            {
                throw new OfferTeamAccessDeniedException('Access was revoked in the meantime.');
            }
        });

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'available')
            ->callTableAction('team_notes', $offer, ['body' => 'too late'])
            ->assertNotified(__('offer_team_notes.access_denied'));

        $this->assertDatabaseCount('offer_team_notes', 0);
    }

    public function testDialogShowsNotesAuthorsAndTheWatchlistHistory(): void
    {
        $offer = $this->availableOffer();
        OfferTeamNote::factory()->for($offer)->create([
            'user_id' => $this->user->getKey(),
            'body' => 'Check the plate',
            'rating' => 3,
        ]);
        $this->app->make(ToggleOfferWatchlist::class)->handle($offer, $this->user);

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'available')
            ->mountTableAction('team_notes', $offer)
            ->assertMountedActionModalSee('Check the plate')
            ->assertMountedActionModalSee('Editor Erika')
            ->assertMountedActionModalSee('★★★☆☆')
            ->assertMountedActionModalSee(__('offer_team_notes.watchlist_added'));
    }

    public function testDialogWithoutAnythingSaysSo(): void
    {
        $offer = $this->availableOffer();
        OfferTeamNote::factory()->for($offer)->create(['user_id' => null, 'body' => null, 'rating' => 2]);
        $this->app->make(ToggleOfferWatchlist::class)->handle($offer);
        $this->app->make(ToggleOfferWatchlist::class)->handle($offer);

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'available')
            ->mountTableAction('team_notes', $offer)
            ->assertMountedActionModalSee(__('offer_team_notes.former_member'))
            ->assertMountedActionModalSee(__('offer_team_notes.watchlist_removed'));

        $fresh = $this->availableOffer();
        Livewire::test(MyOffers::class)
            ->set('activeTab', 'available')
            ->mountTableAction('team_notes', $fresh)
            ->assertMountedActionModalSee(__('offer_team_notes.no_notes'))
            ->assertMountedActionModalSee(__('offer_team_notes.no_watchlist_history'));
    }

    public function testColumnShowsCountAndAverageRating(): void
    {
        $rated = $this->availableOffer();
        OfferTeamNote::factory()->for($rated)->create(['rating' => 4]);
        OfferTeamNote::factory()->for($rated)->create(['rating' => 5]);
        $commentedOnly = $this->availableOffer();
        OfferTeamNote::factory()->for($commentedOnly)->create(['rating' => null]);
        $untouched = $this->availableOffer();

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'available')
            ->assertTableColumnFormattedStateSet('team_notes_count', '2 · ★ 4,5', $rated)
            ->assertTableColumnFormattedStateSet('team_notes_count', '1', $commentedOnly)
            ->assertTableColumnFormattedStateSet('team_notes_count', '-', $untouched);
    }

    public function testRatingOptionsRunFromFiveToOneStar(): void
    {
        $this->assertSame([5, 4, 3, 2, 1], array_keys(TeamNotesActionFactory::ratingOptions()));
        $this->assertSame('★☆☆☆☆', TeamNotesActionFactory::ratingOptions()[1]);
    }

    private function availableOffer(): Assignment
    {
        return Assignment::factory()->forChannel($this->channel)->create([
            'status' => StatusEnum::NOTIFIED->value,
            'expires_at' => now()->addDay(),
        ]);
    }
}
