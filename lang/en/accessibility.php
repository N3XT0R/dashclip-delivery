<?php

declare(strict_types=1);

return [
    'title' => 'Accessibility statement',
    'description' => 'How accessible DashClip Delivery is, what is still missing and how to report barriers.',
    'intro' => 'DashClip Delivery should be usable for everyone, including with a keyboard, a screen reader or strong magnification. We measure it against the Web Content Accessibility Guidelines (WCAG) 2.2, level AA.',
    'status' => [
        'heading' => 'Status',
        'text' => 'The website and the portal meet these requirements in part. This is based on our own check of 28 December 2026, not on an external certification. An automatic test checks the public pages with every change.',
    ],
    'limits' => [
        'heading' => 'Known limitations',
        'items' => [
            'Uploaded videos usually have neither captions nor a description of the pictures.',
            'The game on the "Game" page relies on fast reactions. No function of the platform needs it.',
            'Some legal and technical texts exist in one language only.',
            'A complete test with different screen readers is still to be done.',
        ],
    ],
    'contact' => [
        'heading' => 'Report a barrier',
        'text' => 'Are you stuck somewhere? Use the contact details in the :imprint. If possible, name the page and the assistive technology you use.',
    ],
];
