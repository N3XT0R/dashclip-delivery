<?php

declare(strict_types=1);

namespace App\Services;

use App\Constants\Config\DefaultConfigEntry;
use App\Enum\Announcement\AudienceEnum;
use App\Enum\Announcement\LevelEnum;
use App\Models\Announcement;
use App\Models\User;
use App\Repository\AnnouncementRepository;
use App\Repository\ChannelRepository;
use App\Repository\UserRepository;
use App\Services\Auth\ImpersonationService;
use App\Services\Contracts\ConfigServiceInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Decides which notices a user sees in the portal.
 */
final readonly class AnnouncementService
{
    /** Days the notice about a new version stays visible. */
    private const int RELEASE_NOTICE_DAYS = 14;

    public function __construct(
        private AnnouncementRepository $announcements,
        private ChannelRepository $channels,
        private UserRepository $users,
        private ImpersonationService $impersonation,
        private ConfigServiceInterface $config,
    ) {
    }

    /**
     * @return Collection<int, Announcement>
     */
    public function visibleFor(User $user): Collection
    {
        return $this->announcements->visibleFor($user, $this->audiencesOf($user));
    }

    /**
     * Hide a notice for the rest of its period. An administrator looking at the portal as somebody
     * else does not hide it for that person.
     */
    public function dismiss(int $announcementId, User $user): void
    {
        if (!$this->impersonation->isActive()) {
            $this->announcements->dismiss($announcementId, $user);
        }
    }

    /**
     * Point to the news article of a new version, when administrators switched this on.
     *
     * @param string $version for example 4.16.0
     * @param array{de: string, en: string} $urls article address per language
     */
    public function announceRelease(string $version, array $urls): void
    {
        if (!(bool) $this->config->get(DefaultConfigEntry::ANNOUNCE_RELEASES, 'default', false)) {
            return;
        }

        $this->announcements->create([
            'text_de' => __('announcements.release', ['version' => $version], 'de'),
            'text_en' => __('announcements.release', ['version' => $version], 'en'),
            'link_url_de' => $urls['de'],
            'link_url_en' => $urls['en'],
            'level' => LevelEnum::INFO,
            'audience' => AudienceEnum::ALL,
            'starts_at' => now(),
            'ends_at' => now()->addDays(self::RELEASE_NOTICE_DAYS),
        ]);
    }

    /**
     * Channel operators count as submitters too once they uploaded something themselves.
     *
     * @return list<AudienceEnum>
     */
    private function audiencesOf(User $user): array
    {
        $isOperator = $this->channels->hasUserAccessToAnyChannel($user);
        $audiences = [AudienceEnum::ALL];

        if ($isOperator) {
            $audiences[] = AudienceEnum::CHANNEL_OPERATORS;
        }
        if (!$isOperator || $this->users->hasSubmittedClips($user)) {
            $audiences[] = AudienceEnum::SUBMITTERS;
        }

        return $audiences;
    }
}
