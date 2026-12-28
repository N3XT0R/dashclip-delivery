<?php

declare(strict_types=1);
return [
    'title' => 'Channel Settings',
    'channel_resource' => [
        'indefinite_pause' => 'Pause video reception indefinitely',
        'indefinite_hint' => 'This pause stays active after the scheduled end until you switch it off.',
        'pause_start' => 'Pause starts (:zone)',
        'pause_end' => 'Pause ends (:zone)',
        'schedule_hint' => 'You will receive no new offers during the pause. Existing offers and their deadlines stay unchanged.',
        'cancel_hint' => 'Clear both dates and save to cancel the scheduled pause.',
        'creator_name' => 'Creator Name',
        'show_on_homepage' => 'Show on the homepage',
        'show_on_homepage_hint' => 'While this is active, your channel appears in the public channel list on the homepage.',
        'share_usage_by_default' => 'Share clip usage with submitters',
        'share_usage_by_default_hint' => 'Default for new usage entries. You can change it per offer; existing entries stay as they are.',
        'logo' => 'Logo',
        'logo_hint' => 'Optional logo for the public channel list. PNG, JPEG or WebP, at most 512 KB. Without a logo a neutral symbol is shown.',
        'relation_manager' => [
            'users' => [
                'title' => 'assigned Users',
                'columns' => [
                    'channel' => 'Channel',
                    'email' => 'Email',
                    'verified' => 'Verified',
                ],
            ],
        ],
    ],
];
