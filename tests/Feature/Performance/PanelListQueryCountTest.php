<?php

declare(strict_types=1);

namespace Tests\Feature\Performance;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Enum\Users\RoleEnum;
use App\Filament\Standard\Pages\MyOffers;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\Clip;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\DatabaseTestCase;
use Tests\Support\AssertsQueryCountTrait;

/**
 * Overviews of the portal and the admin area keep a constant number of queries per page.
 */
final class PanelListQueryCountTest extends DatabaseTestCase
{
    use AssertsQueryCountTrait;

    public function testMyOffers(): void
    {
        config()->set('auth.defaults.guard', GuardEnum::STANDARD->value);
        $user = User::factory()->create();
        Role::findOrCreate(RoleEnum::CHANNEL_OPERATOR->value, GuardEnum::STANDARD->value);
        $user->syncRoles([RoleEnum::CHANNEL_OPERATOR->value]);
        $team = $this->app->make(TeamRepository::class)->createOwnTeamForUser($user);
        $channel = Channel::factory()->create();
        $channel->channelUsers()->attach($user, ['is_user_verified' => true]);
        $this->loginToStandardPanel($user, $team);

        $this->assertQueryCountDoesNotGrow(
            'my offers',
            static function (int $rows) use ($channel): void {
                foreach (Video::factory()->count($rows)->create() as $video) {
                    Clip::factory()->forVideo($video)->create(['preview_path' => 'preview.mp4']);
                    Assignment::factory()->forChannel($channel)->forVideo($video)->create();
                }
            },
            static fn () => Livewire::test(MyOffers::class)->assertOk(),
        );
    }

    private function loginToStandardPanel(User $user, Team $team): void
    {
        config()->set('auth.defaults.guard', GuardEnum::STANDARD->value);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        Filament::setTenant($team, true);
        Filament::auth()->login($user);
        $this->actingAs($user, GuardEnum::STANDARD->value);
    }
}
