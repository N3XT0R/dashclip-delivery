<?php

return [
    'navigation_label' => 'Statistics',
    'title' => 'My statistics',
    'period' => [
        'from' => 'From',
        'until' => 'Until',
    ],
    'metrics' => [
        'submitted' => 'Submitted',
        'offered' => 'Offered',
        'downloaded' => 'Downloaded',
    ],
    'weeks' => [
        'heading' => 'Per week',
        'week' => 'Week',
        'from' => 'from :date',
    ],
    'channels' => [
        'heading' => 'By channel',
        'channel' => 'Channel',
        'none' => 'None of your videos was offered to a channel in the selected period.',
    ],
    'empty' => 'In the selected period you submitted no videos in this team, and none was offered or downloaded. Choose a longer period or switch the team.',
    'counting' => 'Your videos in the selected team are counted, each video at most once per number, even when it was offered to several channels or downloaded several times. A download does not mean that the video was published.',
];
