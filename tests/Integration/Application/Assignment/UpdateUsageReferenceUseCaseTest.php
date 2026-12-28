<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Assignment;

use App\Application\Assignment\UpdateUsageReferenceUseCase;
use App\Enum\Guard\GuardEnum;
use App\Enum\StatusEnum;
use App\Enum\Users\RoleEnum;
use App\Exceptions\Assignment\InvalidUsageReferenceException;
use App\Exceptions\Assignment\UsageReferenceNotEditableException;
use App\Models\Activity;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\Download;
use App\Models\User;
use App\Notifications\UsageReferenceSharedNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;
use Tests\DatabaseTestCase;

final class UpdateUsageReferenceUseCaseTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.defaults.guard' => GuardEnum::STANDARD->value, 'activitylog.activity_model' => Activity::class]);
    }

    public function testPersistsChangesAndClearingWithAuthenticatedAuditWithoutChangingNote(): void
    {
        [$assignment, $user] = $this->editableAssignment();
        $this->freezeTime();
        $useCase = $this->app->make(UpdateUsageReferenceUseCase::class);

        $useCase->handle($assignment->getKey(), ' Folge 401 ', ' https://example.com/video ');

        $this->assertSame('Folge 401', $assignment->fresh()->usage_reference);
        $this->assertSame('https://example.com/video', $assignment->fresh()->usage_video_url);
        $this->assertSame('keep-note', $assignment->fresh()->note);
        $activity = $this->usageEvents()->firstOrFail();
        $this->assertSame($user->getKey(), $activity->causer_id);
        $this->assertSame(Assignment::class, $activity->subject_type);
        $this->assertSame($assignment->getKey(), $activity->subject_id);
        $this->assertSame($assignment->channel_id, $activity->properties['channel_id']);
        $this->assertSame($assignment->getKey(), $activity->properties['assignment_id']);
        $this->assertSame(now()->toDateTimeString(), $activity->properties['usage_updated_at']);
        $this->assertSame(now()->toDateTimeString(), $activity->created_at->toDateTimeString());

        $useCase->handle($assignment->getKey(), 'Folge 401', 'https://example.com/video');
        $this->assertSame(1, $this->usageEvents()->count());
        $useCase->handle($assignment->getKey(), 'changed', null);
        $this->assertSame('changed', $assignment->fresh()->usage_reference);
        $this->assertNull($assignment->fresh()->usage_video_url);
        $useCase->handle($assignment->getKey(), ' ', ' ');
        $this->assertNull($assignment->fresh()->usage_reference);
        $this->assertNull($assignment->fresh()->usage_video_url);
        $this->assertSame(3, $this->usageEvents()->count());
    }

    public function testSharingTellsTheSubmitterOnceAndCanBeWithdrawn(): void
    {
        Notification::fake();
        [$assignment] = $this->editableAssignment();
        $submitter = User::factory()->withOwnTeam()->create();
        Clip::factory()->count(2)->for($assignment->video, 'video')->create(['user_id' => $submitter->getKey()]);
        $assignment->video->update(['team_id' => $submitter->teams()->firstOrFail()->getKey()]);
        $useCase = $this->app->make(UpdateUsageReferenceUseCase::class);

        $useCase->handle($assignment->getKey(), 'Folge 401', null);
        Notification::assertNothingSent();

        $useCase->handle($assignment->getKey(), 'Folge 401', 'https://example.com/video', true);
        $useCase->handle($assignment->getKey(), 'Folge 402', 'https://example.com/video', true);

        self::assertNotNull($assignment->fresh()->usage_shared_at);
        Notification::assertSentToTimes($submitter, UsageReferenceSharedNotification::class, 1);
        Notification::assertSentTo(
            $submitter,
            static fn (UsageReferenceSharedNotification $notification): bool => $notification->reference === 'Folge 401'
                && $notification->videoUrl === 'https://example.com/video'
                && str_contains((string) $notification->historyUrl, '/videos/' . $assignment->video_id),
        );

        $useCase->handle($assignment->getKey(), 'Folge 402', 'https://example.com/video');
        self::assertNull($assignment->fresh()->usage_shared_at);
    }

    public function testAnEmptyUsageIsNeverShared(): void
    {
        Notification::fake();
        [$assignment] = $this->editableAssignment();

        $this->app->make(UpdateUsageReferenceUseCase::class)->handle($assignment->getKey(), ' ', null, true);

        self::assertNull($assignment->fresh()->usage_shared_at);
        Notification::assertNothingSent();
    }

    public function testADeletedVideoIsReportedWithoutALink(): void
    {
        Notification::fake();
        [$assignment] = $this->editableAssignment();
        $submitter = User::factory()->create();
        Clip::factory()->for($assignment->video, 'video')->create(['user_id' => $submitter->getKey()]);
        $assignment->video->delete();

        $this->app->make(UpdateUsageReferenceUseCase::class)->handle($assignment->getKey(), 'Folge 401', null, true);

        Notification::assertSentTo(
            $submitter,
            static fn (UsageReferenceSharedNotification $notification): bool => $notification->historyUrl === null,
        );
    }

    public function testInvalidUrlDoesNotPartiallySaveOrLog(): void
    {
        [$assignment] = $this->editableAssignment();
        try {
            $this->app->make(UpdateUsageReferenceUseCase::class)->handle(
                $assignment->getKey(),
                'new text',
                'http://example.com'
            );
            $this->fail('Invalid URL accepted.');
        } catch (InvalidUsageReferenceException) {
            $this->assertNull($assignment->fresh()->usage_reference);
            $this->assertSame(0, $this->usageEvents()->count());
        }
    }

    public function testGuestCannotSave(): void
    {
        [$assignment] = $this->editableAssignment();
        auth()->logout();
        $this->assertDenied($assignment);
    }

    public function testForeignAndMissingAssignmentsCannotSave(): void
    {
        $this->editableAssignment();
        $foreign = Assignment::factory()->create();
        $this->assertDenied($foreign);
        $this->expectException(AuthorizationException::class);
        $this->app->make(UpdateUsageReferenceUseCase::class)->handle(999999, 'text', null);
    }

    public function testRevokedVerificationAndRoleAreRecheckedAfterOpening(): void
    {
        [$assignment, $user] = $this->editableAssignment();
        $useCase = $this->app->make(UpdateUsageReferenceUseCase::class);
        $useCase->handle($assignment->getKey(), 'before', null);
        $assignment->channel->channelUsers()->updateExistingPivot($user->getKey(), ['is_user_verified' => false]);
        $this->assertDenied($assignment);
        $assignment->channel->channelUsers()->updateExistingPivot($user->getKey(), ['is_user_verified' => true]);
        $user->syncRoles([]);
        $this->assertDenied($assignment);
        $this->assertSame('before', $assignment->fresh()->usage_reference);
        $this->assertSame(1, $this->usageEvents()->count());
    }

    public function testDetachedChannelCannotSave(): void
    {
        [$assignment, $user] = $this->editableAssignment();
        $assignment->channel->channelUsers()->detach($user);
        $this->assertDenied($assignment);
    }

    public function testManipulatedChannelIsReloadedFromDatabase(): void
    {
        [$assignment] = $this->editableAssignment();
        $other = Channel::factory()->create();
        $assignment->channel_id = $other->getKey();
        $assignment->save();
        $this->assertDenied($assignment);
    }

    public function testStatusAloneWithoutDownloadDoesNotAllowEditing(): void
    {
        [$assignment] = $this->editableAssignment();
        $assignment->downloads()->delete();
        $this->expectException(UsageReferenceNotEditableException::class);
        $this->app->make(UpdateUsageReferenceUseCase::class)->handle($assignment->getKey(), 'text', null);
    }

    public function testReturnedAssignmentCannotBeEditedEvenWithDownload(): void
    {
        [$assignment] = $this->editableAssignment();
        $assignment->update(['status' => StatusEnum::REJECTED->value]);
        $this->expectException(UsageReferenceNotEditableException::class);
        $this->app->make(UpdateUsageReferenceUseCase::class)->handle($assignment->getKey(), 'text', null);
    }

    public function testAuditFailureRollsBackBothFields(): void
    {
        [$assignment] = $this->editableAssignment();
        Activity::creating(static function (Activity $activity): void {
            if ($activity->description === 'Assignment usage reference updated by channel') {
                throw new UsageReferenceNotEditableException('Audit unavailable.');
            }
        });

        try {
            $this->app->make(UpdateUsageReferenceUseCase::class)->handle(
                $assignment->getKey(),
                'text',
                'https://example.com'
            );
            $this->fail('Audit failure was ignored.');
        } catch (UsageReferenceNotEditableException) {
            $this->assertNull($assignment->fresh()->usage_reference);
            $this->assertNull($assignment->fresh()->usage_video_url);
            $this->assertSame(0, $this->usageEvents()->count());
        }
    }

    private function editableAssignment(): array
    {
        $channel = Channel::factory()->create();
        $user = User::factory()
            ->withRole(RoleEnum::CHANNEL_OPERATOR, GuardEnum::STANDARD->value)
            ->haveAccessToChannel($channel)
            ->create();
        $assignment = Assignment::factory()->forChannel($channel)->create(['status' => StatusEnum::PICKEDUP->value,
             'note' => 'keep-note']);
        Download::factory()->forAssignment($assignment)->create();
        $this->actingAs($user, GuardEnum::STANDARD->value);

        return [$assignment, $user];
    }

    private function assertDenied(Assignment $assignment): void
    {
        $before = $assignment->fresh()->usage_reference;
        $count = $this->usageEvents()->count();
        try {
            $this->app->make(UpdateUsageReferenceUseCase::class)->handle($assignment->getKey(), 'unauthorized', null);
            $this->fail('Unauthorized write accepted.');
        } catch (AuthorizationException) {
            $this->assertSame($before, $assignment->fresh()->usage_reference);
            $this->assertSame($count, $this->usageEvents()->count());
        }
    }

    private function usageEvents(): Builder
    {
        return Activity::query()->where('description', 'Assignment usage reference updated by channel');
    }
}
