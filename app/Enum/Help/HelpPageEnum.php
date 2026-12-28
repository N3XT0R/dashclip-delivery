<?php

declare(strict_types=1);

namespace App\Enum\Help;

use App\Filament\Standard\Clusters\ChannelWorkspace\Resources\ChannelResource\Pages\EditChannel;
use App\Filament\Standard\Pages\DownloadCenter;
use App\Filament\Standard\Pages\MyOffers;
use App\Filament\Standard\Pages\SubmissionStatistics;
use App\Filament\Standard\Pages\TeamMembers;
use App\Filament\Standard\Resources\ChannelTeamResource\Pages\ListChannelTeams;
use App\Filament\Standard\Resources\VideoResource\Pages\CreateVideo;
use App\Filament\Standard\Resources\VideoResource\Pages\ListVideos;
use App\Filament\Standard\Resources\WebhookResource\Pages\ListWebhooks;
use Filament\Support\Contracts\HasLabel;
use N3XT0R\LaravelWebdavServerFilament\Resources\UserWebDavAccountResource\Pages\CreateUserWebDavAccount;
use N3XT0R\LaravelWebdavServerFilament\Resources\UserWebDavAccountResource\Pages\ListUserWebDavAccounts;

/**
 * Portal pages an administrator can attach help to.
 */
enum HelpPageEnum: string implements HasLabel
{
    case UPLOAD = 'upload';
    case VIDEOS = 'videos';
    case WEBDAV = 'webdav';
    case STATISTICS = 'statistics';
    case CHANNEL_SELECTION = 'channel_selection';
    case MY_OFFERS = 'my_offers';
    case DOWNLOAD_CENTER = 'download_center';
    case CHANNEL_SETTINGS = 'channel_settings';
    case WEBHOOKS = 'webhooks';
    case TEAM_MEMBERS = 'team_members';

    public function getLabel(): string
    {
        return __('help.pages.' . $this->value);
    }

    /**
     * @return list<class-string>
     */
    public function pageClasses(): array
    {
        return match ($this) {
            self::UPLOAD => [CreateVideo::class],
            self::VIDEOS => [ListVideos::class],
            self::WEBDAV => [ListUserWebDavAccounts::class, CreateUserWebDavAccount::class],
            self::STATISTICS => [SubmissionStatistics::class],
            self::CHANNEL_SELECTION => [ListChannelTeams::class],
            self::MY_OFFERS => [MyOffers::class],
            self::DOWNLOAD_CENTER => [DownloadCenter::class],
            self::CHANNEL_SETTINGS => [EditChannel::class],
            self::WEBHOOKS => [ListWebhooks::class],
            self::TEAM_MEMBERS => [TeamMembers::class],
        };
    }
}
