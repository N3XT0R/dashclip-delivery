<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard\Resources\VideoResource;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Enum\ProcessingStatusEnum;
use App\Enum\StatusEnum;
use App\Filament\Standard\Resources\VideoResource\Pages\ListVideos;
use App\Models\Assignment;
use App\Enum\Video\DeliveredVersionEnum;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\DatabaseTestCase;

final class VideoActionsTest extends DatabaseTestCase
{
    private User $user;

    private Team $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()
            ->withOwnTeam()
            ->admin(GuardEnum::STANDARD)
            ->create();

        $this->tenant = $this->app->make(TeamRepository::class)->getDefaultTeamForUser($this->user);

        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        Filament::setTenant($this->tenant, true);
        Filament::auth()->login($this->user);
        $this->actingAs($this->user, GuardEnum::STANDARD->value);
        $this->grantVideoPermissions();
    }

    public function testDeleteActionHandlesAnOfferCreatedAfterItsVisibilityCheck(): void
    {
        $video = Video::factory()->for($this->tenant, 'team')->withClips(1, $this->user)->create();
        $component = Livewire::test(ListVideos::class);
        $action = $component->instance()->getTable()->getAction('delete');
        $action->record($video);
        self::assertFalse($action->isHidden());
        Assignment::factory()->forVideo($video)->create([
            'status' => StatusEnum::QUEUED->value,
            'expires_at' => now()->addWeek(),
        ]);

        self::assertFalse($action->process(null, ['record' => $video]));

        $this->assertNotSoftDeleted($video);
        self::assertSame(1, $video->assignments()->count());
    }

    public function testSwitchActionReportsFilesRemovedAfterItsVisibilityCheck(): void
    {
        $video = $this->videoWithBothVersions();
        $revision = $video->delivery_revision;
        $component = Livewire::test(ListVideos::class);
        $action = $component->instance()->getTable()->getAction('switch-version');
        $action->record($video);
        self::assertTrue($action->isVisible());
        Video::query()->whereKey($video->getKey())->update([
            'processing_status' => ProcessingStatusEnum::Deleted->value,
        ]);

        $action->call(['record' => $video]);

        $component->assertNotified(__('filament.video_resource.view.messages.version_not_switchable'));
        $video->refresh();
        self::assertSame(DeliveredVersionEnum::BLURRED, $video->delivered_version);
        self::assertSame('videos/blurred.mp4', $video->path);
        self::assertSame('videos/original.mp4', $video->source_path);
        self::assertSame($revision, $video->delivery_revision);
    }

    private function grantVideoPermissions(): void
    {
        $permissions = [
            'ViewAny:Video',
            'View:Video',
            'Create:Video',
            'Update:Video',
            'Delete:Video',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, GuardEnum::STANDARD->value);
        }

        $this->user->givePermissionTo($permissions);
    }

    private function videoWithBothVersions(): Video
    {
        $video = Video::factory()->for($this->tenant, 'team')->withClips(1, $this->user)->create([
            'path' => 'videos/blurred.mp4',
            'source_path' => 'videos/original.mp4',
            'delivered_version' => DeliveredVersionEnum::BLURRED->value,
        ]);

        return $video->refresh();
    }

}
