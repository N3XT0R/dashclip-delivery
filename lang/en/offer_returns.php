<?php

declare(strict_types=1);

return [
    'field' => [
        'label' => 'Reason (optional)',
        'help' => 'Helps to choose future offers better. Submitters do not see the reason.',
        'none' => 'Not specified',
    ],
    'reasons' => [
        'off_topic' => 'Off topic',
        'technical_quality' => 'Technical quality',
        'already_known' => 'Already known',
        'other' => 'Other reason',
    ],
    'summary' => [
        'heading' => 'Return reasons',
        'description' => 'How often channels returned offers in the selected period, by reason. Giving a reason is optional; submitters do not see the reasons.',
        'channel' => 'Channel',
        'reason' => 'Reason',
        'returns' => 'Returns',
        'empty' => 'No returns in this period.',
    ],
];
