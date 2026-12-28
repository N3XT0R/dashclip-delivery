<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Admin\Resources\EventCategories;

use App\Filament\Admin\Resources\EventCategories\EventCategoryResource;
use App\Filament\Admin\Resources\EventCategories\Pages\CreateEventCategory;
use App\Filament\Admin\Resources\EventCategories\Pages\EditEventCategory;
use App\Models\Clip;
use App\Models\EventCategory;
use App\Models\User;
use App\Repository\EventCategoryRepository;
use Database\Seeders\EventCategorySeeder;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class EventCategoryResourceTest extends DatabaseTestCase
{
    public function testAdministratorsMaintainTheList(): void
    {
        $this->actingAs(User::factory()->admin()->create(['locale' => 'de']));

        Livewire::test(CreateEventCategory::class)
            ->fillForm(['name_de' => 'Baustelle', 'name_en' => 'Road works', 'slug' => 'road-works'])
            ->call('create')
            ->assertHasNoFormErrors();
        $category = EventCategory::query()->where('slug', 'road-works')->sole();
        $clip = Clip::factory()->create();
        $clip->categories()->attach($category);

        $this->get(EventCategoryResource::getUrl('index'))->assertOk()->assertSee(['Baustelle', 'Road works']);
        Livewire::test(EditEventCategory::class, ['record' => $category->getKey()])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        self::assertArrayNotHasKey(
            $category->getKey(),
            $this->app->make(EventCategoryRepository::class)->options(),
        );
        self::assertSame(1, $category->clips()->count());

        Livewire::test(EditEventCategory::class, ['record' => $category->getKey()])->callAction('delete');
        self::assertCount(0, $clip->fresh()?->categories ?? []);
    }

    public function testNamesCannotBreakTheCsvAndMustBeUnique(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateEventCategory::class)
            ->fillForm(['name_de' => 'Hagel, Sturm', 'name_en' => 'Wildlife', 'slug' => 'Not Valid'])
            ->call('create')
            ->assertHasFormErrors(['name_de', 'name_en', 'slug']);
    }

    public function testAnotherSeederRunKeepsChanges(): void
    {
        EventCategory::query()->where('slug', 'curious')->update(['name_de' => 'Skurriles']);

        $this->app->make(EventCategorySeeder::class)->run();

        self::assertSame('Skurriles', EventCategory::query()->where('slug', 'curious')->value('name_de'));
    }

    public function testOtherUsersHaveNoAccess(): void
    {
        $user = User::factory()->create();
        $category = EventCategory::factory()->create();

        self::assertTrue($user->cannot('viewAny', EventCategory::class));
        self::assertTrue($user->cannot('view', $category));
        self::assertTrue($user->cannot('create', EventCategory::class));
        self::assertTrue($user->cannot('update', $category));
        self::assertTrue($user->cannot('delete', $category));
        self::assertTrue($user->cannot('deleteAny', EventCategory::class));
    }
}
