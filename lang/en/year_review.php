<?php

declare(strict_types=1);

return [
    'navigation_label' => 'Year in review',
    'title' => 'My year :year',
    'year' => 'Year',
    'metrics' => [
        'submitted' => 'Videos submitted',
        'channels' => 'Channels reached',
        'downloaded' => 'Videos downloaded',
        'publications' => 'Confirmed usages',
    ],
    'months' => [
        'heading' => 'Per month',
        'month' => 'Month',
        'names' => [
            1 => 'January',
            2 => 'February',
            3 => 'March',
            4 => 'April',
            5 => 'May',
            6 => 'June',
            7 => 'July',
            8 => 'August',
            9 => 'September',
            10 => 'October',
            11 => 'November',
            12 => 'December',
        ],
    ],
    'channel_line' => ':offered offered, :downloaded downloaded',
    'empty' => 'For :year there are no submitted, offered or downloaded videos in this team yet. Choose another year or switch the team.',
    'counting' => 'Your videos in the selected team are counted. A video counts in the year and month it was submitted, offered or downloaded; downloaded several times, it counts once per month and once in the year. A video submitted in December and downloaded in January therefore counts in both years. The numbers match your statistics for the same calendar year. Only you can see this review.',
    'publications' => 'A usage counts once a channel shared it with you, in the year it was shared. Not every channel records usages, and a download does not mean that the video was published.',
];
