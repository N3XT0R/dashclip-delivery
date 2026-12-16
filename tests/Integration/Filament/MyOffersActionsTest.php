<?php

declare(strict_types=1);

namespace Tests\Integration\Filament;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Enum\StatusEnum;
use App\Enum\Users\RoleEnum;
use App\Filament\Standard\Pages\MyOffers;
use App\Filament\Standard\Pages\MyOffers\Table\Actions;
use App\Models\Activity;
use Filament\Forms\Components\Textarea;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\User;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\DatabaseTestCase;

final class MyOffersActionsTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-15 12:00:00');
        config()->set('auth.defaults.guard', GuardEnum::STANDARD->value);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
    }

    public function testNavigationUsesOfferTranslations(): void
    {
        $this->assertSame(__('my_offers.navigation_label'), MyOffers::getNavigationLabel());
        $this->assertSame(__('nav.channel_owner'), MyOffers::getNavigationGroup());
    }

    public function testNoteInputIsDisabledOnlyForNonEditableStatuses(): void
    {
        $this->actingOperator();
        $page = $this->app->make(MyOffers::class);
        foreach ([StatusEnum::QUEUED, StatusEnum::REJECTED] as $status) {
            $assignment = Assignment::factory()->create(['status' => $status->value]);
            $field = $page->getDetailsInfolist($assignment)->getComponent(
                fn ($component): bool => $component instanceof Textarea && $component->getName() === 'note',
                withHidden: true,
            );

            $this->assertInstanceOf(Textarea::class, $field);
            $this->assertSame($status === StatusEnum::REJECTED, $field->isDisabled());
        }
    }

    public function testNoteAndReturnActionsAreVisibleOnlyForReturnableRecordsInActiveTabs(): void
    {
        [$channel] = $this->actingOperator();
        $page = $this->app->make(MyOffers::class);
        $actions = $this->app->make(Actions::class);
        $assignment = Assignment::factory()->forChannel($channel)->create([
            'status' => StatusEnum::QUEUED->value, 'expires_at' => now()->addDay(),
        ]);
        foreach ([$actions->submit($page), $actions->returnOffer($page)] as $action) {
            $page->activeTab = 'available';
            $this->assertFalse($action->record(null)->isVisible());
            $this->assertTrue($action->record($assignment)->isVisible());
            $page->activeTab = 'returned';
            $this->assertFalse($action->isVisible());
            $page->activeTab = 'downloaded';
            $this->assertTrue($action->isVisible());
            $assignment->expires_at = now()->subDay();
            $this->assertFalse($action->isVisible());
            $assignment->expires_at = now()->addDay();
        }
        $assignment->video->delete();
        $assignment->refresh();
        $this->assertFalse($actions->submit($page)->record($assignment)->isVisible());
        $this->assertFalse($actions->returnOffer($page)->record($assignment)->isVisible());
    }

    public function testNoteActionPersistsNoteWithoutOverwritingUsageAndNotifiesOperator(): void
    {
        [$channel, $user] = $this->actingOperator();
        $assignment = Assignment::factory()->forChannel($channel)->create([
            'status' => StatusEnum::QUEUED->value, 'note' => 'before',
            'usage_reference' => 'Folge 401', 'usage_video_url' => 'https://example.com/video',
        ]);
        $page = Livewire::test(MyOffers::class)->set('note', 'updated');
        $action = $this->app->make(Actions::class)->submit($page->instance());

        ($action->getActionFunction())($assignment);

        $this->assertSame('updated', $assignment->fresh()->note);
        $this->assertSame('Folge 401', $assignment->fresh()->usage_reference);
        $this->assertSame('https://example.com/video', $assignment->fresh()->usage_video_url);
        $activity = Activity::query()->where('description', 'Assignment note updated by channel')->sole();
        $this->assertSame($user->getKey(), $activity->causer_id);
        $this->assertSame($assignment->getKey(), $activity->subject_id);
        $page->assertNotified(__('my_offers.notifications.note_updated.title'));
    }

    public function testReturnActionPersistsRejectionAndRefreshesAvailableTable(): void
    {
        [$channel, $user] = $this->actingOperator();
        $assignment = Assignment::factory()->forChannel($channel)->create([
            'status' => StatusEnum::QUEUED->value, 'expires_at' => now()->addDay(),
        ]);

        Livewire::test(MyOffers::class)
            ->assertCanSeeTableRecords([$assignment])
            ->callTableAction('return', $assignment)
            ->assertHasNoTableActionErrors()
            ->assertCanNotSeeTableRecords([$assignment]);

        $this->assertSame(StatusEnum::REJECTED->value, $assignment->fresh()->status);
        $activity = Activity::query()->where('description', 'Assignment rejected by channel')->sole();
        $this->assertSame($user->getKey(), $activity->causer_id);
        $this->assertSame($assignment->getKey(), $activity->subject_id);
    }

    /**
     * @return array{0: Channel, 1: User}
     */
    private function actingOperator(): array
    {
        $user = User::factory()->create();
        Role::findOrCreate(RoleEnum::CHANNEL_OPERATOR->value, GuardEnum::STANDARD->value);
        $user->syncRoles([RoleEnum::CHANNEL_OPERATOR->value]);
        $team = $this->app->make(TeamRepository::class)->createOwnTeamForUser($user);
        $channel = Channel::factory()->create();
        $channel->channelUsers()->attach($user, ['is_user_verified' => true]);
        Filament::setTenant($team, true);
        Filament::auth()->login($user);
        $this->actingAs($user, GuardEnum::STANDARD->value);

        return [$channel, $user];
    }
}
