<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enum\Help\HelpPageEnum;
use App\Models\HelpLink;
use Illuminate\Database\Seeder;

class HelpLinkSeeder extends Seeder
{
    /** Page of the help site => German title, English title, portal page. */
    private const array ARTICLES = [
        'upload-video' => ['Video hochladen', 'Upload a video', HelpPageEnum::UPLOAD],
        'track-videos' => ['Videos verfolgen', 'Track your videos', HelpPageEnum::VIDEOS],
        'webdav-upload' => ['Upload per WebDAV', 'Upload via WebDAV', HelpPageEnum::WEBDAV],
        'statistics' => ['Statistik verstehen', 'Understand the statistics', HelpPageEnum::STATISTICS],
        'choose-channels' => ['Kanäle auswählen', 'Choose channels', HelpPageEnum::CHANNEL_SELECTION],
        'my-offers' => ['Angebote sichten und herunterladen', 'Review and download offers', HelpPageEnum::MY_OFFERS],
        'download-center' => ['Das Download-Center', 'The download center', HelpPageEnum::DOWNLOAD_CENTER],
        'channel-settings' => ['Kanaleinstellungen', 'Channel settings', HelpPageEnum::CHANNEL_SETTINGS],
        'webhooks' => ['Webhooks einrichten', 'Set up webhooks', HelpPageEnum::WEBHOOKS],
        'teams' => ['Gemeinsam im Team', 'Working as a team', HelpPageEnum::TEAM_MEMBERS],
    ];

    /**
     * Link the matching article of the help site on the most important pages. Only runs while no
     * link exists, so nothing an administrator changed or removed comes back.
     */
    public function run(): void
    {
        if (HelpLink::query()->exists()) {
            return;
        }

        $site = rtrim((string) config('services.help.url'), '/');
        foreach (self::ARTICLES as $slug => [$titleDe, $titleEn, $page]) {
            HelpLink::query()->create([
                'title_de' => $titleDe,
                'title_en' => $titleEn,
                'url_de' => $site . '/' . $slug,
                'url_en' => $site . '/en/' . $slug,
                'pages' => [$page],
            ]);
        }
    }
}
