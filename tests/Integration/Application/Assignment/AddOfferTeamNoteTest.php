<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Assignment;

use App\Application\Assignment\AddOfferTeamNote;
use App\Enum\StatusEnum;
use App\Exceptions\Offer\InvalidOfferTeamNoteException;
use App\Exceptions\Offer\OfferTeamAccessDeniedException;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\OfferTeamNote;
use App\Models\User;
use App\Repository\OfferTeamNoteRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

final class AddOfferTeamNoteTest extends DatabaseTestCase
{
    private Channel $channel;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->channel = Channel::factory()->create();
        $this->member = User::factory()->haveAccessToChannel($this->channel)->create();
    }

    public function testMemberAddsATrimmedCommentWithRatingWithoutTouchingTheOffer(): void
    {
        $assignment = Assignment::factory()->forChannel($this->channel)->create([
            'status' => StatusEnum::NOTIFIED->value,
            'expires_at' => now()->addDays(3)->startOfSecond(),
        ]);

        $note = $this->app->make(AddOfferTeamNote::class)->handle($assignment, $this->member, "  Good for episode 12  \n", 4);

        self::assertSame('Good for episode 12', $note->body);
        self::assertSame(4, $note->rating);
        self::assertSame($this->channel->getKey(), $note->channel_id);
        self::assertTrue($note->user->is($this->member));
        self::assertTrue($note->assignment->is($assignment));
        $fresh = $assignment->fresh();
        self::assertSame(StatusEnum::NOTIFIED->value, $fresh->status);
        self::assertTrue($fresh->expires_at->eq(now()->addDays(3)->startOfSecond()));
    }

    public function testRatingAloneOrCommentAloneIsEnough(): void
    {
        $assignment = Assignment::factory()->forChannel($this->channel)->create();
        $useCase = $this->app->make(AddOfferTeamNote::class);

        $useCase->handle($assignment, $this->member, '   ', 5);
        $useCase->handle($assignment, $this->member, 'Maybe', null);

        $notes = $this->app->make(OfferTeamNoteRepository::class)->forAssignment($assignment);
        self::assertSame([['Maybe', null], [null, 5]], $notes->map(fn (OfferTeamNote $note): array => [$note->body, $note->rating])->all());
    }

    /**
     * @return array<string, array{string|null, int|null, string, string}>
     */
    public static function invalidNotes(): array
    {
        return [
            'empty' => [' ', null, 'body', 'offer_team_notes.validation.empty'],
            'too long' => [str_repeat('a', 2001), null, 'body', 'offer_team_notes.validation.too_long'],
            'rating too low' => [null, 0, 'rating', 'offer_team_notes.validation.rating'],
            'rating too high' => [null, 6, 'rating', 'offer_team_notes.validation.rating'],
        ];
    }

    #[DataProvider('invalidNotes')]
    public function testInvalidNotesAreRefusedWithTheFieldToFix(?string $body, ?int $rating, string $field, string $key): void
    {
        $assignment = Assignment::factory()->forChannel($this->channel)->create();

        try {
            $this->app->make(AddOfferTeamNote::class)->handle($assignment, $this->member, $body, $rating);
            self::fail('The note must be refused.');
        } catch (InvalidOfferTeamNoteException $exception) {
            self::assertSame($field, $exception->field);
            self::assertSame($key, $exception->translationKey);
        }

        $this->assertDatabaseCount('offer_team_notes', 0);
    }

    public function testPeopleWithoutAccessToTheChannelCannotAddNotes(): void
    {
        $assignment = Assignment::factory()->forChannel($this->channel)->create();
        $otherChannelOperator = User::factory()->haveAccessToChannel(Channel::factory()->create())->create();

        $this->expectException(OfferTeamAccessDeniedException::class);

        try {
            $this->app->make(AddOfferTeamNote::class)->handle($assignment, $otherChannelOperator, 'Nice', 5);
        } finally {
            $this->assertDatabaseCount('offer_team_notes', 0);
        }
    }
}
