<?php

declare(strict_types=1);

return [
    'action' => 'Resubmit',
    'heading' => 'Resubmit video',
    'confirm' => 'Resubmit',
    'rules' => 'A video can be resubmitted once, at the earliest 4 weeks after its last offer ended. Channels that downloaded or returned it do not get it again; expired offers only within the offer rounds. The history so far is kept.',
    'done' => 'The video is back in the distribution and will be offered again at most once in the next run.',
    'failed' => 'The video cannot be resubmitted.',
    'states' => [
        'allowed' => 'The video is still available and can be resubmitted. :count channel(s) can still receive it.',
        'not_permitted' => 'Only the person who submitted the video can resubmit it.',
        'still_in_distribution' => 'The video is still in distribution or has an open offer.',
        'already_resubmitted' => 'The video was already resubmitted once.',
        'never_distributed' => 'The video was never distributed; it was deleted before it was offered.',
        'files_removed' => 'The files of the video were already removed. Please upload the video again.',
        'waiting_period' => 'Resubmitting is possible from :date (4 weeks after the last offer ended).',
        'no_channel_left' => 'There is no channel left that may still receive the video.',
    ],
];
