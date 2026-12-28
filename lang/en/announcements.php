<?php

declare(strict_types=1);

return [
    'singular' => 'Notice',
    'plural' => 'Portal notices',
    'more' => 'Read more',
    'dismiss' => 'Hide notice',
    'release' => 'Version :version is here. Read what is new.',
    'levels' => [
        'info' => 'Info',
        'warning' => 'Warning',
    ],
    'audiences' => [
        'all' => 'Everyone',
        'submitters' => 'Submitters',
        'channel_operators' => 'Channel operators',
    ],
    'fields' => [
        'text' => 'Text',
        'text_de' => 'Text (German)',
        'text_en' => 'Text (English)',
        'link_url_de' => 'Link (German)',
        'link_url_en' => 'Link (English)',
        'level' => 'Type',
        'audience' => 'Audience',
        'starts_at' => 'Visible from',
        'ends_at' => 'Visible until',
    ],
    'hints' => [
        'link' => 'Optional, HTTPS only. If only one link is entered, it is used for both languages.',
        'ends_at' => 'Whoever hides the notice does not see it again until then.',
    ],
];
