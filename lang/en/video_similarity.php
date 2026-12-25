<?php

declare(strict_types=1);

return [
    'title' => 'Similar videos',
    'subheading' => 'Newly processed videos that look like an earlier one, for example re-encoded or trimmed copies. A match is only a hint: nothing is deleted or rejected automatically, and submitters do not see matches with other people\'s videos.',
    'columns' => [
        'new_video' => 'New video',
        'earlier_video' => 'Earlier video',
        'score' => 'Matching frames',
        'status' => 'Status',
        'found_at' => 'Found',
    ],
    'status' => [
        'open' => 'To review',
        'confirmed' => 'Same scene',
        'dismissed' => 'Different',
    ],
    'actions' => [
        'confirm' => 'Same scene',
        'dismiss' => 'Different',
    ],
];
