<?php

declare(strict_types=1);

namespace Tests\Integration\Filament\Standard\Clusters\ChannelWorkspace\Resources\ChannelResource\Pages;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Enum\Users\RoleEnum;
use App\Auth\Abilities\AccessChannelPageAbility;
use App\Auth\Abilities\Contracts\AbilityContract;
use App\Filament\Standard\Clusters\ChannelWorkspace\Resources\ChannelResource\Pages\EditChannel;
use App\Models\Channel;
use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use App\Repository\TeamRepository;
use Spatie\Permission\Models\Permission;
use Tests\DatabaseTestCase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

final class EditChannelTest extends DatabaseTestCase
{
    private User $user;

    private Channel $channel;

    private Team $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('filament-shield.enabled', false);
        $this->allowChannelPolicies();

        $this->channel = Channel::factory()->create([
            'name' => 'My Channel',
            'email' => 'creator@example.test',
            'creator_name' => 'Creator Name',
            'youtube_name' => 'creator',
            'is_video_reception_paused' => false,
        ]);

        $this->allowChannelAccessAbility();
        $this->allowChannelGate();
        $this->user = User::factory()
            ->withOwnTeam()
            ->withRole(RoleEnum::CHANNEL_OPERATOR, GuardEnum::STANDARD->value)
            ->haveAccessToChannel($this->channel)
            ->create();

        $this->grantChannelPermissions();

        $this->tenant = app(TeamRepository::class)->getDefaultTeamForUser($this->user);

        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        Filament::setTenant($this->tenant, true);
        Filament::auth()->login($this->user);
        $this->actingAs($this->user, GuardEnum::STANDARD->value);
        $this->actingAs($this->user);
    }

    public function testEditPageValidatesAndUpdatesChannel(): void
    {
        Livewire::test(EditChannel::class, ['record' => $this->channel->getKey()])
            ->assertSuccessful()
            ->assertActionVisible('view')
            ->assertFormSet([
                'name' => 'My Channel',
                'creator_name' => 'Creator Name',
                'email' => 'creator@example.test',
                'youtube_name' => 'creator',
                'is_video_reception_paused' => false,
            ])
            ->fillForm([
                'name' => '',
                'email' => '',
            ])
            ->call('save')
            ->assertHasFormErrors([
                'name' => 'required',
                'email' => 'required',
            ])
            ->fillForm([
                'name' => 'Updated Channel',
                'email' => 'new@example.test',
                'youtube_name' => 'new-handle',
                'is_video_reception_paused' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->channel->refresh();

        $this->assertSame('Updated Channel', $this->channel->getAttribute('name'));
        $this->assertSame('new@example.test', $this->channel->getAttribute('email'));
        $this->assertSame('new-handle', $this->channel->getAttribute('youtube_name'));
        $this->assertTrue($this->channel->getAttribute('is_video_reception_paused'));
    }

    public function testRemovingALogoLeavesTheScheduledPauseIntact(): void
    {
        $disk = Storage::fake('public');
        $path = 'channel-logos/break.png';
        $disk->put($path, 'logo');
        $this->channel->update([
            'logo_path' => $path,
            'reception_pause_starts_at' => now()->subDay()->startOfMinute(),
            'reception_pause_ends_at' => now()->addDay()->startOfMinute(),
        ]);

        $form = Livewire::test(EditChannel::class, ['record' => $this->channel->getKey()]);
        $key = array_key_first($form->get('data.logo_path'));
        $form->call('callSchemaComponentMethod', 'form.logo_path', 'deleteUploadedFile', [$key])
            ->call('save')->assertHasNoFormErrors();

        $disk->assertMissing($path);
        self::assertNull($this->channel->refresh()->logo_path);
        self::assertTrue($this->channel->isReceptionPaused());
    }

    public function testOperatorCanScheduleChangeAndClearAPauseWithoutEnablingReception(): void
    {
        $start = '2031-07-14 08:00:00';
        $end = '2031-07-21 08:00:00';
        $form = Livewire::test(EditChannel::class, ['record' => $this->channel->getKey()])
            ->assertSee('Europe/Berlin')
            ->fillForm(['reception_pause_starts_at' => $start])
            ->call('save')
            ->assertHasFormErrors(['reception_pause_ends_at' => 'required_with'])
            ->fillForm(['reception_pause_ends_at' => $start])
            ->call('save')
            ->assertHasFormErrors(['reception_pause_ends_at' => 'after'])
            ->fillForm(['reception_pause_ends_at' => $end])
            ->call('save')
            ->assertHasNoFormErrors();

        self::assertSame($start, $this->channel->refresh()->reception_pause_starts_at->toDateTimeString());
        self::assertSame($end, $this->channel->reception_pause_ends_at->toDateTimeString());
        self::assertFalse($this->channel->is_video_reception_paused);

        $form->fillForm([
            'reception_pause_ends_at' => '2031-07-22 09:30:00',
            'is_video_reception_paused' => true,
        ])->call('save')->assertHasNoFormErrors();
        self::assertSame('2031-07-22 09:30:00', $this->channel->refresh()->reception_pause_ends_at->toDateTimeString());

        $form->fillForm(['reception_pause_starts_at' => null])
            ->call('save')
            ->assertHasFormErrors(['reception_pause_starts_at' => 'required_with'])
            ->fillForm(['reception_pause_ends_at' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        self::assertNull($this->channel->refresh()->reception_pause_starts_at);
        self::assertNull($this->channel->reception_pause_ends_at);
        self::assertTrue($this->channel->is_video_reception_paused);
    }

    private function allowChannelAccessAbility(): void
    {
        $this->app->bind(AccessChannelPageAbility::class, static fn (): AbilityContract => new class () implements AbilityContract {
            public function check(User $user): bool
            {
                return true;
            }

            public function checkForChannel(User $user, ?Channel $channel = null): bool
            {
                return true;
            }
        });
    }

    private function allowChannelGate(): void
    {
        Gate::after(static function (User $user, string $ability): ?bool {
            if (in_array($ability, ['page.channels.access', 'page.channels.access_for_channel'], true)) {
                return true;
            }

            return null;
        });
    }

    private function allowChannelPolicies(): void
    {
        Gate::before(static function (User $user, string $ability, array $arguments = []): ?bool {
            if (($arguments[0] ?? null) instanceof Channel || ($arguments[0] ?? null) === Channel::class) {
                return true;
            }

            return null;
        });
    }

    private function grantChannelPermissions(): void
    {
        $permissions = [
            'ViewAny:Channel',
            'View:Channel',
            'Update:Channel',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, GuardEnum::STANDARD->value);
        }

        $this->user->givePermissionTo($permissions);
    }
}
