<?php

declare(strict_types=1);

namespace Tests\Feature\Standard\Pages;

use App\Enum\Guard\GuardEnum;
use App\Enum\OfferExportFormatEnum;
use App\Enum\PanelEnum;
use App\Enum\StatusEnum;
use App\Enum\Users\RoleEnum;
use App\Filament\Standard\Exports\OfferExporter;
use App\Filament\Standard\Pages\DownloadCenter;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamRepository;
use App\Services\OfferExportFileService;
use Filament\Actions\Exports\Models\Export;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\Constraints\SeeInOrder;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\DatabaseTestCase;

final class DownloadCenterTest extends DatabaseTestCase
{
    private User $operator;
    private Channel $channel;
    private OfferExportFileService $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-15 09:00:00');
        Storage::fake('local');
        $this->files = $this->app->make(OfferExportFileService::class);
        $guard = GuardEnum::STANDARD->value;
        config()->set('auth.defaults.guard', $guard);
        $this->operator = User::factory()->create();
        $this->operator->assignRole(Role::findOrCreate(RoleEnum::CHANNEL_OPERATOR->value, $guard));
        $team = $this->app->make(TeamRepository::class)->createOwnTeamForUser($this->operator);
        $this->channel = Channel::factory()->create();
        $this->channel->channelUsers()->attach($this->operator, ['is_user_verified' => true]);
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        Filament::setTenant($team, true);
        Filament::auth()->login($this->operator);
        $this->actingAs($this->operator, $guard);
    }

    public function testOnlyTheOperatorsRecentChannelRequestsAreListed(): void
    {
        $pending = $this->requestZip(['completed_at' => null]);
        $hidden = [
            $this->requestZip(['offer_channel_id' => Channel::factory()->create()->getKey()]),
            $this->requestZip(['offer_channel_id' => null]),
            $this->requestZip(['user_id' => User::factory()->create()->getKey()]),
            $this->requestZip(['exporter' => 'OtherExporter']),
            $this->requestZip(['created_at' => now()->subDays(2)]),
        ];

        self::assertSame('Kanalbetreiber', DownloadCenter::getNavigationGroup());
        Livewire::test(DownloadCenter::class)
            ->assertOk()
            ->assertSeeText('Download-Center')
            ->assertSeeText('In Vorbereitung')
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords($hidden)
            ->assertTableActionHidden('download', $pending)
            ->assertTableActionHidden('retry', $pending);

        $this->channel->channelUsers()->detach($this->operator);
        Livewire::test(DownloadCenter::class)->assertForbidden();
    }

    public function testReadyDownloadsShowTheirDeadlineAndSeparatePackedAndSkippedVideos(): void
    {
        $packed = $this->offer('packed.mp4');
        $skipped = $this->offer('missing.mp4');
        $partial = $this->requestZip([
            'offer_assignment_ids' => json_encode([$packed->getKey(), $skipped->getKey()]),
            'successful_rows' => 1,
            'total_rows' => 2,
        ]);
        $ready = $this->requestZip(['successful_rows' => 1]);
        foreach ([$partial, $ready] as $export) {
            Storage::disk('local')->put($this->files->zipPath($export), 'zip');
            $this->files->writePackedIds($export, [$packed->getKey()]);
        }

        $page = Livewire::test(DownloadCenter::class)
            ->assertSeeText('Bereit')
            ->assertSeeText('Teilweise bereit')
            ->assertSeeText('16.12.2026, 09:00')
            ->assertTableActionHasUrl('download', OfferExportFormatEnum::downloadPath($partial, 'standard'), $partial)
            ->assertTableActionHidden('retry', $ready)
            ->mountTableAction('contents', $partial);
        self::assertThat(
            ['Im ZIP', 'packed.mp4', 'Übersprungen', 'missing.mp4'],
            new SeeInOrder($page->getMountedActionModalHtml()),
        );
    }

    public function testADeletedArchiveDoesNotExposeAStaleDownloadLink(): void
    {
        $export = $this->requestZip(['successful_rows' => 1, 'offer_assignment_ids' => '[1]']);

        Livewire::test(DownloadCenter::class)
            ->assertSeeText('Abgelaufen')
            ->assertTableActionHidden('contents', $export)
            ->assertTableActionHidden('download', $export)
            ->assertTableActionVisible('retry', $export);
    }

    public function testRetryRechecksTheOriginalOffersAndLeavesUnavailableOnesOut(): void
    {
        Notification::fake();
        config()->set('filament.default_filesystem_disk', 'local');
        config()->set('queue.default', 'sync');
        $available = $this->offer('available.mp4');
        $returned = $this->offer('returned.mp4');
        Storage::disk('local')->put($available->video->path, 'available-content');
        Storage::disk('local')->put($returned->video->path, 'returned-content');
        $export = $this->requestZip([
            'created_at' => now()->subHours(25),
            'offer_assignment_ids' => json_encode([$available->getKey(), $returned->getKey()]),
        ]);

        $page = Livewire::test(DownloadCenter::class)
            ->assertSeeText('Abgelaufen')
            ->assertTableActionHidden('download', $export)
            ->mountTableAction('retry', $export);
        $returned->update(['status' => StatusEnum::REJECTED->value]);
        $page->callMountedTableAction()->assertHasNoTableActionErrors();

        $retry = Export::query()->whereKeyNot($export->getKey())->sole();
        self::assertSame(1, $retry->total_rows);
        self::assertSame($this->operator->getKey(), $retry->user_id);
        self::assertSame($this->channel->getKey(), $retry->offer_channel_id);
        self::assertNotNull($retry->completed_at);
        self::assertSame([$available->getKey()], $this->files->packedIds($retry));
        $this->get(OfferExportFormatEnum::downloadPath($retry, GuardEnum::STANDARD->value))->assertOk();
        self::assertSame(StatusEnum::PICKEDUP->value, $available->refresh()->status);
        self::assertSame(StatusEnum::REJECTED->value, $returned->refresh()->status);
    }

    public function testRevokedMembershipPreventsRetryingAPreviouslyVisibleRequest(): void
    {
        Bus::fake();
        $offer = $this->offer('revoked.mp4');
        $failed = $this->requestZip(['offer_assignment_ids' => json_encode([$offer->getKey()])]);
        $page = Livewire::test(DownloadCenter::class)->mountTableAction('retry', $failed);

        $this->channel->channelUsers()->detach($this->operator);
        $page->call('callMountedAction');

        self::assertSame(1, Export::query()->count());
    }

    public function testFailedRequestWithNoAvailableOffersDoesNotQueueAnEmptyExport(): void
    {
        Bus::fake();
        $offer = $this->offer('expired.mp4');
        $offer->update(['expires_at' => now()->subMinute()]);
        $failed = $this->requestZip(['offer_assignment_ids' => json_encode([$offer->getKey()])]);

        Livewire::test(DownloadCenter::class)
            ->assertSeeText('Fehlgeschlagen')
            ->assertTableActionHidden('download', $failed)
            ->callTableAction('retry', $failed)
            ->assertNotified(__('download_center.unavailable'));

        self::assertSame(1, Export::query()->count());
    }

    private function offer(string $name): Assignment
    {
        return Assignment::factory()
            ->forChannel($this->channel)
            ->forVideo(Video::factory()->create(['original_name' => $name]))
            ->create();
    }

    private function requestZip(array $attributes): Export
    {
        return Export::query()->create([
            'exporter' => OfferExporter::class,
            'user_id' => $this->operator->getKey(),
            'file_disk' => 'local',
            'file_name' => 'trip',
            'total_rows' => 1,
            'completed_at' => now(),
            'offer_channel_id' => $this->channel->getKey(),
            'offer_assignment_ids' => '[]',
            ...$attributes,
        ]);
    }
}
