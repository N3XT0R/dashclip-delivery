<?php

declare(strict_types=1);

return [
    'heading' => 'Interest profile',
    'description' => 'Tell us which clips suit your channel. If you leave this empty, you receive offers as before.',
    'preferred' => 'Preferred categories',
    'preferred_hint' => 'Matching videos are more likely to be offered to you. Your quota and the fair distribution stay in place.',
    'excluded' => 'Excluded categories',
    'excluded_hint' => 'Videos with these categories are not offered to you, not even as the preferred channel.',
    'min_seconds' => 'Clips from (seconds)',
    'max_seconds' => 'Clips up to (seconds)',
    'overlap' => 'A category cannot be preferred and excluded at the same time.',
    'max_too_small' => 'The maximum length must be at least the minimum length.',
    'preview' => [
        'action' => 'Check the effect',
        'title' => 'Trial run with the videos waiting right now',
        'result' => 'With the saved profile you would receive :current offers, with the entered one :scenario. Nothing was saved. The next real run draws anew and can differ.',
        'too_many' => 'You have just started several trial runs. Please try again in a few minutes.',
    ],
];
