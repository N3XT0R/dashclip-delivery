<?php

declare(strict_types=1);

namespace App\Services;

use App\Constants\Config\DefaultConfigEntry;
use App\Enum\PanelEnum;
use App\Filament\Standard\Pages\MyOffers;
use App\Models\Assignment;
use App\Models\Channel;
use App\Models\User;
use App\Notifications\OffersExpiringNotification;
use App\Repository\AssignmentRepository;
use App\Repository\ChannelRepository;
use App\Repository\TeamRepository;
use App\Services\Contracts\ConfigServiceInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reminds channel operators of offers that end soon and were not downloaded yet.
 */
final readonly class OfferExpiryReminderService
{
    public const int DEFAULT_HOURS = 48;

    public function __construct(
        private AssignmentRepository $assignments,
        private ChannelRepository $channels,
        private TeamRepository $teams,
        private ConfigServiceInterface $config,
    ) {
    }

    /**
     * Hours before the deadline in which an offer counts as ending soon; 0 switches reminders off.
     */
    public function hours(): int
    {
        return max(0, (int) $this->config->get(
            DefaultConfigEntry::OFFER_REMINDER_HOURS,
            'default',
            self::DEFAULT_HOURS,
        ));
    }

    /**
     * Remind each channel at most once per calendar day, also while its reception is paused.
     *
     * @return int number of channels reminded
     */
    public function remind(): int
    {
        $hours = $this->hours();
        if ($hours === 0) {
            return 0;
        }

        $reminded = 0;
        foreach ($this->assignments->expiringWithin($hours)->groupBy('channel_id') as $offers) {
            $channel = $offers->first()->channel;
            $operators = $this->channels->verifiedUsers($channel);

            if ($operators->isEmpty() || $channel->offer_reminder_sent_at?->isToday()) {
                continue;
            }

            // stored first: a failed message must not lead to a second reminder on the same day
            $this->channels->markOfferReminderSent($channel);
            $operators->each(fn (User $operator) => $this->notify($operator, $channel, $offers, $hours));
            $reminded++;
        }

        return $reminded;
    }

    /**
     * @param Collection<int, Assignment> $offers
     */
    private function notify(User $operator, Channel $channel, Collection $offers, int $hours): void
    {
        $team = $this->teams->getWorkingTeamForUser($operator);

        $operator->notify(new OffersExpiringNotification(
            channelName: $channel->name,
            count: $offers->count(),
            hours: $hours,
            watchlist: $offers
                ->filter(static fn (Assignment $offer): bool => $offer->watchlistEntry !== null)
                ->map(static fn (Assignment $offer): string => (string) $offer->video->original_name)
                ->values()
                ->all(),
            url: $team === null ? null : MyOffers::getUrl(
                ['filters' => ['expiring_soon' => ['isActive' => true]]],
                panel: PanelEnum::STANDARD->value,
                tenant: $team,
            ),
        ));
    }
}
