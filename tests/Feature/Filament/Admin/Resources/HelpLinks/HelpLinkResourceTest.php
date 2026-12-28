<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Admin\Resources\HelpLinks;

use App\Enum\Help\HelpPageEnum;
use App\Filament\Admin\Resources\HelpLinks\HelpLinkResource;
use App\Filament\Admin\Resources\HelpLinks\Pages\CreateHelpLink;
use App\Filament\Admin\Resources\HelpLinks\Pages\EditHelpLink;
use App\Filament\Admin\Resources\HelpLinks\Pages\ListHelpLinks;
use App\Models\HelpLink;
use App\Models\User;
use Database\Seeders\HelpLinkSeeder;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class HelpLinkResourceTest extends DatabaseTestCase
{
    private const array VALID = [
        'title_de' => 'Mehrere Videos',
        'title_en' => 'Several videos',
        'url_de' => 'https://help.example.test/mehrere#start',
        'url_en' => 'https://help.example.test/en/several',
        'pages' => ['upload', 'videos'],
    ];

    public function testAdministratorsAssignAnArticleToSeveralPages(): void
    {
        HelpLink::query()->delete();
        $this->actingAs(User::factory()->admin()->create(['locale' => 'de']));

        Livewire::test(CreateHelpLink::class)->fillForm(self::VALID)->call('create')->assertHasNoFormErrors();
        $link = HelpLink::query()->latest('id')->firstOrFail();
        self::assertSame([HelpPageEnum::UPLOAD, HelpPageEnum::VIDEOS], $link->pages->all());

        Livewire::test(EditHelpLink::class, ['record' => $link->getKey()])
            ->fillForm(['pages' => ['webdav']])->call('save')->assertHasNoFormErrors();
        self::assertSame([HelpPageEnum::WEBDAV], $link->refresh()->pages->all());
        Livewire::test(ListHelpLinks::class)->assertCanSeeTableRecords([$link]);
        $this->get(HelpLinkResource::getUrl('index'))->assertOk()->assertSee('Mehrere Videos');

        Livewire::test(EditHelpLink::class, ['record' => $link->getKey()])->callAction('delete');
        self::assertModelMissing($link);
    }

    public function testOnlySecureAddressesAreAccepted(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateHelpLink::class)
            ->fillForm([...self::VALID, 'url_de' => 'javascript:alert(1)', 'url_en' => 'http://x.test', 'pages' => []])
            ->call('create')
            ->assertHasFormErrors(['url_de', 'url_en', 'pages']);
    }

    public function testSeedingAgainKeepsWhatAdministratorsChanged(): void
    {
        $count = HelpLink::query()->count();
        HelpLink::query()->firstOrFail()->delete();

        $this->app->make(HelpLinkSeeder::class)->run();

        self::assertSame($count - 1, HelpLink::query()->count());
    }

    public function testOtherUsersHaveNoAccess(): void
    {
        $user = User::factory()->create();
        $link = HelpLink::factory()->create();

        self::assertTrue($user->cannot('viewAny', HelpLink::class));
        self::assertTrue($user->cannot('view', $link));
        self::assertTrue($user->cannot('create', HelpLink::class));
        self::assertTrue($user->cannot('update', $link));
        self::assertTrue($user->cannot('delete', $link));
        self::assertTrue($user->cannot('deleteAny', HelpLink::class));
    }
}
