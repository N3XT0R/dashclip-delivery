<?php

declare(strict_types=1);

return [
    'title' => 'Ähnliche Videos',
    'subheading' => 'Neu verarbeitete Videos, die einem früheren ähneln, etwa neu kodierte oder gekürzte Kopien. Ein Treffer ist nur ein Hinweis: Nichts wird automatisch gelöscht oder abgewiesen, und Einsender sehen keine Treffer mit Videos anderer Personen.',
    'columns' => [
        'new_video' => 'Neues Video',
        'earlier_video' => 'Früheres Video',
        'score' => 'Übereinstimmende Bilder',
        'status' => 'Status',
        'found_at' => 'Gefunden',
    ],
    'status' => [
        'open' => 'Zu prüfen',
        'confirmed' => 'Gleiche Szene',
        'dismissed' => 'Verschieden',
    ],
    'actions' => [
        'confirm' => 'Gleiche Szene',
        'dismiss' => 'Verschieden',
    ],
];
