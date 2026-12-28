<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Assignment;

use App\Application\Assignment\ToggleOfferWatchlist;
use App\Enum\StatusEnum;
use App\Models\Assignment;
use App\Models\User;
use App\Repository\OfferTeamNoteRepository;
use Tests\DatabaseTestCase;

final class ToggleOfferWatchlistTest extends DatabaseTestCase
{
    public function testMarksAndUnmarksWithoutTouchingStatusOrDeadline(): void
    {
        $deadline = now()->addDays(5)->startOfSecond();
        $assignment = Assignment::factory()->create([
            'status' => StatusEnum::NOTIFIED->value,
            'expires_at' => $deadline,
        ]);
        $user = User::factory()->create();
        $toggle = $this->app->make(ToggleOfferWatchlist::class);

        self::assertTrue($toggle->handle($assignment, $user));
        $this->assertDatabaseHas('offer_watchlist_entries', [
            'assignment_id' => $assignment->getKey(),
            'user_id' => $user->getKey(),
        ]);
        self::assertSame($user->getKey(), $assignment->watchlistEntry->user->getKey());
        self::assertTrue($assignment->watchlistEntry->assignment->is($assignment));

        self::assertFalse($toggle->handle($assignment, $user));
        $this->assertDatabaseMissing('offer_watchlist_entries', ['assignment_id' => $assignment->getKey()]);
        self::assertNull($assignment->watchlistEntry);

        $fresh = $assignment->fresh();
        self::assertSame(StatusEnum::NOTIFIED->value, $fresh->status);
        self::assertTrue($fresh->expires_at->eq($deadline));
    }

    public function testTheMarkIsSharedByTheChannelTeam(): void
    {
        $assignment = Assignment::factory()->create();
        $toggle = $this->app->make(ToggleOfferWatchlist::class);
        $toggle->handle($assignment, User::factory()->create());

        self::assertFalse($toggle->handle($assignment, User::factory()->create()));
        $this->assertDatabaseCount('offer_watchlist_entries', 0);
    }

    public function testEntryGoesWithItsOffer(): void
    {
        $assignment = Assignment::factory()->create();
        $this->app->make(ToggleOfferWatchlist::class)->handle($assignment);

        $assignment->delete();

        $this->assertDatabaseCount('offer_watchlist_entries', 0);
    }

    public function testEveryChangeOfTheSharedMarkIsTraceable(): void
    {
        $assignment = Assignment::factory()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $toggle = $this->app->make(ToggleOfferWatchlist::class);

        $toggle->handle($assignment, $first);
        $toggle->handle($assignment, $second);

        $history = $this->app->make(OfferTeamNoteRepository::class)->watchlistHistory($assignment);
        self::assertSame(
            [OfferTeamNoteRepository::WATCHLIST_REMOVED, OfferTeamNoteRepository::WATCHLIST_ADDED],
            $history->pluck('description')->all()
        );
        self::assertTrue($history->first()->causer->is($second));
        self::assertTrue($history->last()->causer->is($first));
    }
}
