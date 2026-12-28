<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Enum\StatusEnum;
use App\Enum\Users\RoleEnum;
use App\Exceptions\Assignment\UsageReferenceNotEditableException;
use App\Filament\Standard\Pages\MyOffers;
use App\Filament\Standard\Pages\MyOffers\Table\UsageReferenceActionFactory;
use App\Models\Activity;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Download;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class UsageReferenceActionFactoryTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-15 12:00:00');
        config()->set('auth.defaults.guard', GuardEnum::STANDARD->value);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
    }

    public function testUsageActionSavesBothFieldsWithoutChangingNoteEvenWhenReturnIsUnavailable(): void
    {
        [$channel] = $this->actingOperator();
        $assignment = Assignment::factory()->forChannel($channel)->create([
            'status' => StatusEnum::PICKEDUP->value, 'note' => 'keep-note',
            'expires_at' => now()->subDays(30),
        ]);
        Download::factory()->forAssignment($assignment)->create();

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'downloaded')
            ->callTableAction('edit_usage_reference', $assignment, data: [
                'usage_reference' => 'Folge 401',
                'usage_video_url' => 'https://example.com/video',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Folge 401', $assignment->fresh()->usage_reference);
        $this->assertSame('https://example.com/video', $assignment->fresh()->usage_video_url);
        $this->assertSame('keep-note', $assignment->fresh()->note);
    }

    public function testNewEntriesStartWithTheChannelDefaultAndExistingOnesKeepTheirChoice(): void
    {
        [$channel] = $this->actingOperator();
        $channel->update(['share_usage_by_default' => true]);
        $new = Assignment::factory()->forChannel($channel)->create(['status' => StatusEnum::PICKEDUP->value]);
        $hidden = Assignment::factory()->forChannel($channel)->create([
            'status' => StatusEnum::PICKEDUP->value,
            'usage_reference' => 'Folge 400',
        ]);
        Download::factory()->forAssignment($new)->create();
        Download::factory()->forAssignment($hidden)->create();

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'downloaded')
            ->mountTableAction('edit_usage_reference', $hidden)
            ->assertSchemaStateSet(['usage_is_shared' => false])
            ->unmountAction()
            ->mountTableAction('edit_usage_reference', $new)
            ->assertSchemaStateSet(['usage_is_shared' => true])
            ->fillForm(['usage_reference' => 'Folge 401'])
            ->callMountedAction()
            ->assertHasNoErrors();

        self::assertNotNull($new->fresh()->usage_shared_at);
        self::assertNull($hidden->fresh()->usage_shared_at);
    }

    public function testNestedUsageActionReturnsToUpdatedDetailsAndKeepsUnsavedNote(): void
    {
        [$channel] = $this->actingOperator();
        $assignment = Assignment::factory()->forChannel($channel)->create([
            'status' => StatusEnum::PICKEDUP->value,
            'note' => 'persisted note',
            'usage_reference' => 'old reference',
            'usage_video_url' => 'https://example.com/old',
        ]);
        Download::factory()->forAssignment($assignment)->create();

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'downloaded')
            ->mountTableAction('view_details', $assignment)
            ->assertSet('mountedActions.0.name', 'view_details')
            ->assertMountedActionModalSee('old reference')
            ->fillForm(['note' => 'unsaved note draft'])
            ->mountAction('edit_usage_reference')
            ->fillForm([
                'usage_reference' => 'updated reference',
                'usage_video_url' => 'https://example.com/updated',
            ])
            ->callMountedAction()
            ->assertHasNoErrors()
            ->assertSet('mountedActions.0.name', 'view_details')
            ->assertCount('mountedActions', 1)
            ->assertMountedActionModalSee('updated reference')
            ->assertMountedActionModalSee('https://example.com/updated')
            ->assertMountedActionModalDontSee('old reference')
            ->assertSchemaStateSet(['note' => 'unsaved note draft']);

        $this->assertDatabaseHas('assignments', [
            'id' => $assignment->getKey(),
            'usage_reference' => 'updated reference',
            'usage_video_url' => 'https://example.com/updated',
            'note' => 'persisted note',
        ]);
    }

    public function testUsageActionReportsLocalizedFieldErrorWithoutPartialPersistence(): void
    {
        [$channel] = $this->actingOperator();
        $assignment = Assignment::factory()->forChannel($channel)->create(['status' => StatusEnum::PICKEDUP->value]);
        Download::factory()->forAssignment($assignment)->create();

        Livewire::test(MyOffers::class)
            ->set('activeTab', 'downloaded')
            ->callTableAction('edit_usage_reference', $assignment, data: [
                'usage_reference' => 'new text', 'usage_video_url' => 'http://example.com',
            ])
            ->assertHasTableActionErrors(['usage_video_url'])
            ->assertHasErrors(['mountedActions.0.data.usage_video_url' => __('my_offers.usage.invalid_url')]);

        $this->assertNull($assignment->fresh()->usage_reference);
        $this->assertSame(
            0,
            \App\Models\Activity::query()->where(
                'description',
                'Assignment usage reference updated by channel'
            )->count()
        );
    }

    public function testUsageActionRechecksVerificationAfterDialogWasOpened(): void
    {
        [$channel, $user] = $this->actingOperator();
        $assignment = Assignment::factory()->forChannel($channel)->create(['status' => StatusEnum::PICKEDUP->value]);
        Download::factory()->forAssignment($assignment)->create();
        $page = Livewire::test(MyOffers::class)->set('activeTab', 'downloaded')
            ->mountTableAction('edit_usage_reference', $assignment)
            ->setTableActionData(['usage_reference' => 'denied', 'usage_video_url' => null]);
        $channel->channelUsers()->updateExistingPivot($user->getKey(), ['is_user_verified' => false]);

        $page->callMountedTableAction()->assertForbidden();

        $this->assertNull($assignment->fresh()->usage_reference);
    }

    public function testUsageActionDoesNotPersistWhenDownloadDisappearsAfterOpening(): void
    {
        [$channel] = $this->actingOperator();
        $assignment = Assignment::factory()->forChannel($channel)->create(['status' => StatusEnum::PICKEDUP->value]);
        Download::factory()->forAssignment($assignment)->create();
        $page = Livewire::test(MyOffers::class)->set('activeTab', 'downloaded')
            ->mountTableAction('edit_usage_reference', $assignment)
            ->setTableActionData(['usage_reference' => 'not saved', 'usage_video_url' => null]);
        $assignment->downloads()->delete();

        $page->callMountedTableAction()->assertHasNoTableActionErrors();

        $this->assertNull($assignment->fresh()->usage_reference);
    }

    public function testUsageActionReportsDomainFailureAndRollsBackBothFields(): void
    {
        config(['activitylog.activity_model' => Activity::class]);
        [$channel] = $this->actingOperator();
        $assignment = Assignment::factory()->forChannel($channel)->create(['status' => StatusEnum::PICKEDUP->value]);
        Download::factory()->forAssignment($assignment)->create();
        Activity::creating(static function (Activity $activity): void {
            if ($activity->description === 'Assignment usage reference updated by channel') {
                throw new UsageReferenceNotEditableException('Audit unavailable.');
            }
        });

        Livewire::test(MyOffers::class)->set('activeTab', 'downloaded')
            ->callTableAction('edit_usage_reference', $assignment, data: [
                'usage_reference' => 'not saved', 'usage_video_url' => 'https://example.com/video',
            ])
            ->assertHasTableActionErrors(['usage_reference'])
            ->assertHasErrors(['mountedActions.0.data.usage_reference' => __('my_offers.usage.not_editable')]);

        $this->assertNull($assignment->fresh()->usage_reference);
        $this->assertNull($assignment->fresh()->usage_video_url);
        $this->assertSame(
            0,
            Activity::query()->where(
                'description',
                'Assignment usage reference updated by channel'
            )->count()
        );
    }

    public function testUsageActionIsOnlyVisibleForPickedUpOffersWithADownload(): void
    {
        $pickedUpWithoutDownload = Assignment::factory()->create(['status' => StatusEnum::PICKEDUP->value]);
        $pickedUpWithDownload = Assignment::factory()->create(['status' => StatusEnum::PICKEDUP->value]);
        Download::factory()->forAssignment($pickedUpWithDownload)->create();
        $notifiedWithDownload = Assignment::factory()->create(['status' => StatusEnum::NOTIFIED->value]);
        Download::factory()->forAssignment($notifiedWithDownload)->create();

        $isVisible = static fn (Assignment $assignment): bool => app(UsageReferenceActionFactory::class)
            ->make()
            ->record($assignment->load('downloads'))
            ->isVisible();

        $this->assertFalse($isVisible($pickedUpWithoutDownload));
        $this->assertTrue($isVisible($pickedUpWithDownload));
        $this->assertFalse($isVisible($notifiedWithDownload));
    }

    /**
     * @return array{0: Channel, 1: User}
     */
    private function actingOperator(): array
    {
        $channel = Channel::factory()->create();
        $user = User::factory()
            ->withRole(RoleEnum::CHANNEL_OPERATOR, GuardEnum::STANDARD->value)
            ->withOwnTeam()
            ->haveAccessToChannel($channel)
            ->create();
        $team = $user->teams()->where('owner_id', $user->getKey())->firstOrFail();
        Filament::setTenant($team, true);
        Filament::auth()->login($user);
        $this->actingAs($user, GuardEnum::STANDARD->value);

        return [$channel, $user];
    }
}
