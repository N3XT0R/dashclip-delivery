<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Constants\Config\DefaultConfigEntry;
use App\Enum\Announcement\AudienceEnum;
use App\Enum\Announcement\LevelEnum;
use App\Facades\Cfg;
use App\Models\Announcement;
use App\Models\Channel;
use App\Models\User;
use App\Models\Video;
use App\Services\AnnouncementService;
use App\Services\Auth\ImpersonationService;
use Tests\DatabaseTestCase;

final class AnnouncementServiceTest extends DatabaseTestCase
{
    private const array URLS = ['de' => 'https://example.test/neu', 'en' => 'https://example.test/new'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-14 10:00:00');
    }

    public function testOnlyRunningNoticesAppearWithWarningsFirst(): void
    {
        $info = Announcement::factory()->create();
        $warning = Announcement::factory()->create(['level' => LevelEnum::WARNING]);
        Announcement::factory()->create(['starts_at' => now()->addMinute()]);
        Announcement::factory()->create(['ends_at' => now()]);

        self::assertSame(
            [$warning->getKey(), $info->getKey()],
            $this->service()->visibleFor(User::factory()->create())->modelKeys(),
        );
    }

    public function testNoticesReachTheirAudience(): void
    {
        $forSubmitters = Announcement::factory()->forAudience(AudienceEnum::SUBMITTERS)->create()->getKey();
        $forOperators = Announcement::factory()->forAudience(AudienceEnum::CHANNEL_OPERATORS)->create()->getKey();
        $submitter = User::factory()->create();
        $operator = User::factory()->haveAccessToChannel(Channel::factory()->create())->create();
        $both = User::factory()->haveAccessToChannel(Channel::factory()->create())->create();
        Video::factory()->withClips(1, $both)->create();

        self::assertSame([$forSubmitters], $this->service()->visibleFor($submitter)->modelKeys());
        self::assertSame([$forOperators], $this->service()->visibleFor($operator)->modelKeys());
        self::assertEqualsCanonicalizing(
            [$forSubmitters, $forOperators],
            $this->service()->visibleFor($both)->modelKeys(),
        );
    }

    public function testAHiddenNoticeStaysHiddenForThatUserOnly(): void
    {
        $announcement = Announcement::factory()->create();
        [$user, $other] = User::factory()->count(2)->create();

        $this->service()->dismiss($announcement->getKey(), $user);
        $this->service()->dismiss($announcement->getKey(), $user);
        $this->service()->dismiss(999999, $user);

        self::assertCount(0, $this->service()->visibleFor($user));
        self::assertCount(1, $this->service()->visibleFor($other));
    }

    public function testAnAdministratorLookingAsSomebodyElseHidesNothingForThem(): void
    {
        $announcement = Announcement::factory()->create();
        $administrator = User::factory()->admin()->create();
        $user = User::factory()->create();
        $this->app->make(ImpersonationService::class)->start($administrator, $user);

        $this->service()->dismiss($announcement->getKey(), $user);

        self::assertCount(1, $this->service()->visibleFor($user));
    }

    public function testReleasesAreOnlyAnnouncedWhenSwitchedOn(): void
    {
        $this->service()->announceRelease('4.16.0', self::URLS);
        self::assertSame(0, Announcement::query()->count());

        Cfg::set(DefaultConfigEntry::ANNOUNCE_RELEASES, true, 'default', 'bool');
        $this->service()->announceRelease('4.16.0', self::URLS);

        $announcement = Announcement::query()->sole();
        self::assertStringContainsString('4.16.0', $announcement->text('de'));
        self::assertSame('Version 4.16.0 is here. Read what is new.', $announcement->text('en'));
        self::assertSame(self::URLS['de'], $announcement->linkUrl('de'));
        self::assertSame(self::URLS['en'], $announcement->linkUrl('en'));
        self::assertSame('2026-12-28 10:00:00', $announcement->ends_at->toDateTimeString());
    }

    public function testASingleLinkIsUsedForBothLanguages(): void
    {
        $announcement = Announcement::factory()->create(['link_url_en' => self::URLS['en']]);

        self::assertSame(self::URLS['en'], $announcement->linkUrl('de'));
        self::assertNull(Announcement::factory()->create()->linkUrl('en'));
    }

    private function service(): AnnouncementService
    {
        return $this->app->make(AnnouncementService::class);
    }
}
