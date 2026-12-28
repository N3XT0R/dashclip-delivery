<?php

declare(strict_types=1);

return [
    'title' => 'My data',
    'description' => 'Download what we have stored about you, or delete your account.',
    'export' => [
        'action' => 'Export data',
        'description' => 'We collect your account details, teams, videos with description and history, offers and downloads as JSON and CSV. Once everything is ready, you receive a link by email and in the portal.',
        'started' => 'Your export is being prepared. We will send you the link once it is ready.',
        'ready' => [
            'title' => 'Your data export is ready',
            'body' => 'The link is valid for :hours hours.',
            'action' => 'Download',
        ],
    ],
    'delete' => [
        'action' => 'Delete account',
        'heading' => 'Delete account for good?',
        'confirm' => 'Delete account for good',
        'consequences' => [
            'Your access, settings and personal details are removed at once. This cannot be undone.',
            'Videos without an open offer are deleted, their files after the usual retention period.',
            'Open offers stay valid until their deadline. If no channel downloads the video, it is deleted afterwards.',
            'A channel can keep using videos it has already downloaded. Your name is no longer shown with them.',
            'Videos in teams owned by others stay there without your name. You leave these teams.',
            'If you run a channel, the channel stays. If it should go too, tell us beforehand.',
            'If you want to keep your data, export it first.',
        ],
        'method' => 'How do you want to confirm?',
        'password' => 'Current password',
        'done' => 'Your account was deleted.',
        'errors' => [
            'administrator' => 'Administrator accounts cannot be deleted here. Give up the administrator role first.',
            'teams' => 'You still own teams with other members. Hand over ownership on the "Team members" page or remove the other members:',
        ],
    ],
];
