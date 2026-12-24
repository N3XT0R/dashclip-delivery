<?php

declare(strict_types=1);

namespace Tests\Feature\Standard\Pages\MyOffers;

use App\Enum\Guard\GuardEnum;
use App\Enum\Offer\OfferReturnReasonEnum;
use App\Enum\PanelEnum;
use App\Enum\StatusEnum;
use App\Enum\Users\RoleEnum;
use App\Filament\Standard\Pages\MyOffers;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\User;
use App\Repository\TeamRepository;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\DatabaseTestCase;

final class OfferChangeActionsTest extends DatabaseTestCase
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

    public function testReturningAnAvailableOfferRejectsIt(): void
    {
        $offer = $this->availableOffer();

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'available')
            ->callTableAction('return', $offer)
            ->assertHasNoTableActionErrors();

        $this->assertSame(StatusEnum::REJECTED->value, $offer->fresh()->getRawOriginal('status'));
        $this->assertDatabaseHas('offer_returns', ['assignment_id' => $offer->getKey(), 'reason' => null]);
    }

    public function testAReturnKeepsTheChosenReasonApartFromTheNote(): void
    {
        $offer = $this->availableOffer();
        $offer->forceFill(['note' => 'private'])->save();

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'available')
            ->callTableAction('return', $offer, ['reason' => OfferReturnReasonEnum::ALREADY_KNOWN->value])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('offer_returns', [
            'assignment_id' => $offer->getKey(),
            'channel_id' => $this->channel->getKey(),
            'offer_round' => 1,
            'reason' => OfferReturnReasonEnum::ALREADY_KNOWN->value,
        ]);
        $this->assertSame('private', $offer->fresh()->note);
    }

    public function testCancellingTheReturnStoresNothing(): void
    {
        $offer = $this->availableOffer();

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'available')
            ->mountTableAction('return', $offer)
            ->setTableActionData(['reason' => OfferReturnReasonEnum::OFF_TOPIC->value])
            ->unmountTableAction();

        $this->assertNotSame(StatusEnum::REJECTED->value, $offer->fresh()->getRawOriginal('status'));
        $this->assertDatabaseCount('offer_returns', 0);
    }

    public function testSavingTheNoteInTheDetailsStoresItAndConfirms(): void
    {
        $offer = $this->availableOffer();

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'available')
            ->mountAction(TestAction::make('view_details')->table($offer))
            ->fillForm(['note' => 'Used in the evening show'])
            ->callAction('submit')
            ->assertNotified(__('my_offers.notifications.note_updated.title'));

        $this->assertSame('Used in the evening show', $offer->fresh()->note);
    }

    private function availableOffer(): Assignment
    {
        return Assignment::factory()->forChannel($this->channel)->create([
            'status' => StatusEnum::NOTIFIED->value,
            'expires_at' => now()->addDay(),
        ]);
    }
}
