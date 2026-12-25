<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Team;

use App\Enum\Guard\GuardEnum;
use App\Mail\TeamInvitationMail;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Repository\TeamRepository;
use Tests\DatabaseTestCase;

final class TeamInvitationControllerTest extends DatabaseTestCase
{
    private const string TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = User::factory()->withOwnTeam()->create(['name' => 'Papa']);
        $this->team = $this->app->make(TeamRepository::class)->createTeamForOwner($owner, 'Familie Müller');
    }

    public function testGuestsAreSentToSignInFirst(): void
    {
        $this->get(route('team-invitations.accept', ['token' => self::TOKEN]))
            ->assertRedirect();

        $this->assertSame(1, $this->team->users()->count());
    }

    public function testSignedInInviteeJoinsAndLandsInTheTeam(): void
    {
        $mama = User::factory()->withOwnTeam()->create(['email' => 'mama@example.com']);
        TeamInvitation::factory()->for($this->team)->withToken(self::TOKEN)->create(['email' => 'mama@example.com']);

        $response = $this->actingAs($mama, GuardEnum::STANDARD->value)
            ->get(route('team-invitations.accept', ['token' => self::TOKEN]));

        $response->assertRedirect();
        $this->assertStringContainsString($this->team->slug, (string) $response->headers->get('Location'));
        $this->assertTrue($this->team->users()->whereKey($mama->getKey())->exists());
    }

    public function testInvalidLinkLeadsBackWithoutJoining(): void
    {
        $someone = User::factory()->withOwnTeam()->create();

        $this->actingAs($someone, GuardEnum::STANDARD->value)
            ->get(route('team-invitations.accept', ['token' => self::TOKEN]))
            ->assertRedirect();

        $this->assertFalse($this->team->users()->whereKey($someone->getKey())->exists());
    }

    public function testInvitationMailContainsTheAcceptLink(): void
    {
        $invitation = TeamInvitation::factory()->for($this->team)->create(['invited_by' => $this->team->owner_id]);

        $html = (new TeamInvitationMail($invitation, self::TOKEN))->render();

        $this->assertStringContainsString(route('team-invitations.accept', ['token' => self::TOKEN]), $html);
        $this->assertStringContainsString('Familie Müller', $html);
        $this->assertStringContainsString('Papa', $html);
    }

    public function testInvitationMailWithoutInviterStillReads(): void
    {
        $invitation = TeamInvitation::factory()->for($this->team)->create();

        $html = (new TeamInvitationMail($invitation, self::TOKEN))->render();

        $this->assertStringContainsString(__('teams.mail.intro', ['team' => 'Familie Müller']), $html);
    }
}
