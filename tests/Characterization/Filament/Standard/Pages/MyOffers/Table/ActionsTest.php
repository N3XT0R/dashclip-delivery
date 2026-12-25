<?php

declare(strict_types=1);

namespace Tests\Characterization\Filament\Standard\Pages\MyOffers\Table;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Enum\StatusEnum;
use App\Enum\Users\RoleEnum;
use App\Filament\Standard\Pages\MyOffers;
use App\Filament\Standard\Pages\MyOffers\Table\Actions;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\User;
use App\Repository\TeamRepository;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\DatabaseTestCase;

/**
 * Pins when an offer can be returned or its note saved, before the two actions share their visibility
 * rule (ADR 0023).
 */
final class ActionsTest extends DatabaseTestCase
{
    private Channel $channel;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('auth.defaults.guard', GuardEnum::STANDARD->value);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        $user = User::factory()->create();
        Role::findOrCreate(RoleEnum::CHANNEL_OPERATOR->value, GuardEnum::STANDARD->value);
        $user->syncRoles([RoleEnum::CHANNEL_OPERATOR->value]);
        $team = $this->app->make(TeamRepository::class)->createOwnTeamForUser($user);
        $this->channel = Channel::factory()->create();
        $this->channel->channelUsers()->attach($user, ['is_user_verified' => true]);
        Filament::setTenant($team, true);
        Filament::auth()->login($user);
        $this->actingAs($user, GuardEnum::STANDARD->value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function offerChangeActions(): array
    {
        return ['return offer' => ['returnOffer'], 'save note' => ['submit']];
    }

    #[DataProvider('offerChangeActions')]
    public function testIsVisibleForAReturnableOfferOnTheAvailableAndDownloadedTabs(string $factory): void
    {
        $offer = $this->offer(StatusEnum::NOTIFIED, now()->addDay());

        $this->assertTrue($this->isVisible($factory, 'available', $offer));
        $this->assertTrue($this->isVisible($factory, 'downloaded', $offer));
    }

    #[DataProvider('offerChangeActions')]
    public function testIsHiddenOnTheExpiredAndReturnedTabs(string $factory): void
    {
        $offer = $this->offer(StatusEnum::NOTIFIED, now()->addDay());

        $this->assertFalse($this->isVisible($factory, 'expired', $offer));
        $this->assertFalse($this->isVisible($factory, 'returned', $offer));
    }

    #[DataProvider('offerChangeActions')]
    public function testIsHiddenWhenTheVideoOfTheOfferWasDeleted(string $factory): void
    {
        $offer = $this->offer(StatusEnum::PICKEDUP, now()->addDay());
        $offer->video->delete();

        $this->assertFalse($this->isVisible($factory, 'available', $offer->fresh()));
    }

    #[DataProvider('offerChangeActions')]
    public function testIsHiddenWhenTheOfferIsNoLongerReturnable(string $factory): void
    {
        $this->assertFalse($this->isVisible($factory, 'available', $this->offer(StatusEnum::NOTIFIED, now()->subMinute())));
        $this->assertFalse($this->isVisible($factory, 'available', $this->offer(StatusEnum::REJECTED, now()->addDay())));
    }

    #[DataProvider('offerChangeActions')]
    public function testIsHiddenWithoutARecord(string $factory): void
    {
        $this->assertFalse($this->isVisible($factory, 'available', null));
    }

    private function offer(StatusEnum $status, \DateTimeInterface $expiresAt): Assignment
    {
        return Assignment::factory()->forChannel($this->channel)->create([
            'status' => $status->value,
            'expires_at' => $expiresAt,
        ]);
    }

    private function isVisible(string $factory, string $tab, ?Assignment $offer): bool
    {
        /** @var MyOffers $page */
        $page = Livewire::test(MyOffers::class)->set('activeTab', $tab)->instance();
        /** @var Action $action */
        $action = $this->app->make(Actions::class)->{$factory}($page);
        $action->record($offer);

        return $action->isVisible();
    }
}
