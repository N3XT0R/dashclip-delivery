<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Admin\Resources\Announcements;

use App\Enum\Announcement\AudienceEnum;
use App\Enum\Announcement\LevelEnum;
use App\Filament\Admin\Resources\Announcements\AnnouncementResource;
use App\Filament\Admin\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Admin\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Admin\Resources\Announcements\Pages\ListAnnouncements;
use App\Models\Announcement;
use App\Models\User;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class AnnouncementResourceTest extends DatabaseTestCase
{
    private const array VALID = [
        'text_de' => 'Wartung heute Abend',
        'text_en' => 'Maintenance tonight',
        'link_url_de' => 'https://example.test/wartung',
        'level' => LevelEnum::WARNING,
        'audience' => AudienceEnum::SUBMITTERS,
        'starts_at' => '2026-12-14 20:00:00',
        'ends_at' => '2026-12-14 22:00:00',
    ];

    public function testAdministratorsCreateEditListAndDeleteNotices(): void
    {
        $this->actingAs(User::factory()->admin()->create(['locale' => 'de']));

        Livewire::test(CreateAnnouncement::class)->fillForm(self::VALID)->call('create')->assertHasNoFormErrors();
        $announcement = Announcement::query()->sole();
        self::assertSame(LevelEnum::WARNING, $announcement->level);
        self::assertSame(AudienceEnum::SUBMITTERS, $announcement->audience);

        Livewire::test(EditAnnouncement::class, ['record' => $announcement->getKey()])
            ->fillForm(['text_de' => 'Wartung morgen'])->call('save')->assertHasNoFormErrors();
        Livewire::test(ListAnnouncements::class)
            ->assertCanSeeTableRecords([$announcement])
            ->assertSee('Einsender');
        $this->get(AnnouncementResource::getUrl('index'))->assertOk()->assertSee('Wartung morgen');

        Livewire::test(EditAnnouncement::class, ['record' => $announcement->getKey()])->callAction('delete');
        self::assertSame(0, Announcement::query()->count());
    }

    public function testRejectsInsecureLinksAndAnEndBeforeTheStart(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateAnnouncement::class)
            ->fillForm([
                ...self::VALID,
                'link_url_de' => 'http://example.test',
                'link_url_en' => 'javascript:alert(1)',
                'ends_at' => '2026-12-14 19:00:00',
            ])
            ->call('create')
            ->assertHasFormErrors(['link_url_de', 'link_url_en', 'ends_at']);
    }

    public function testOtherUsersHaveNoAccess(): void
    {
        $user = User::factory()->create();
        $announcement = Announcement::factory()->create();

        self::assertTrue($user->cannot('viewAny', Announcement::class));
        self::assertTrue($user->cannot('view', $announcement));
        self::assertTrue($user->cannot('create', Announcement::class));
        self::assertTrue($user->cannot('update', $announcement));
        self::assertTrue($user->cannot('delete', $announcement));
        self::assertTrue($user->cannot('deleteAny', Announcement::class));
    }
}
