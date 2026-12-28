<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Filament\Standard\Resources\VideoResource;
use App\Models\Team;
use App\Models\User;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

final class InstallableAppTest extends DatabaseTestCase
{
    public function testTheManifestNamesIconsAndAReachableShareTarget(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('standalone', $manifest['display']);
        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));
            self::assertSame($icon['sizes'], $width . 'x' . $height);
        }
        self::assertSame(route('share-video', absolute: false), $manifest['share_target']['action']);
        self::assertStringContainsString(
            "SHARE_PATH = '" . $manifest['share_target']['action'] . "'",
            (string) file_get_contents(public_path('share-worker.js')),
        );
    }

    #[DataProvider('methods')]
    public function testSharingLeadsToTheUploadFormOfTheWorkingTeam(string $method): void
    {
        $user = $this->user();
        $this->actingAs($user, GuardEnum::STANDARD->value);

        $response = $this->call($method, route('share-video'))->assertRedirect();

        self::assertSame(
            VideoResource::getUrl('create', ['shared' => 1], panel: 'standard', tenant: $this->team($user)),
            $response->headers->get('Location'),
        );
        $this->get((string) $response->headers->get('Location'))
            ->assertOk()
            ->assertSee('wasShared: true', false)
            ->assertSee(asset('manifest.json'))
            ->assertSee(__('upload_app.broken.restart'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function methods(): iterable
    {
        yield 'share worker' => ['GET'];
        yield 'browser without the worker' => ['POST'];
    }

    public function testGuestsSignInFirstAndThenReachTheForm(): void
    {
        $this->get(route('share-video'))
            ->assertRedirect(Filament::getPanel(PanelEnum::STANDARD->value)->getLoginUrl());

        self::assertSame(route('share-video'), session('url.intended'));
    }

    public function testTheUploadFormDoesNotWaitForAShareOtherwise(): void
    {
        $user = $this->user();

        $this->actingAs($user, GuardEnum::STANDARD->value)
            ->get(VideoResource::getUrl('create', panel: 'standard', tenant: $this->team($user)))
            ->assertOk()
            ->assertSee('wasShared: false', false);
    }

    private function user(): User
    {
        return User::factory()->withOwnTeam()->standard()->create();
    }

    private function team(User $user): Team
    {
        return $this->app->make(TeamRepository::class)->getDefaultTeamForUser($user);
    }
}
