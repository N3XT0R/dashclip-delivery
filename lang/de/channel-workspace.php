<?php

declare(strict_types=1);
return [
    'title' => 'Kanaleinstellungen',
    'channel_resource' => [
        'indefinite_pause' => 'Videoempfang unbefristet pausieren',
        'indefinite_hint' => 'Diese Pause bleibt auch nach dem geplanten Ende aktiv, bis du sie ausschaltest.',
        'pause_start' => 'Pausenbeginn (:zone)',
        'pause_end' => 'Pausenende (:zone)',
        'schedule_hint' => 'Während der Pause erhältst du keine neuen Angebote. Laufende Angebote und ihre Fristen bleiben bestehen.',
        'cancel_hint' => 'Leere beide Zeitfelder und speichere, um die geplante Pause aufzuheben.',
        'creator_name' => 'Name des Creators',
        'show_on_homepage' => 'Auf der Startseite anzeigen',
        'show_on_homepage_hint' => 'Ist die Anzeige aktiv, erscheint dein Kanal in der öffentlichen Kanalliste auf der Startseite.',
        'share_usage_by_default' => 'Verwendungsnachweise für Einsender freigeben',
        'share_usage_by_default_hint' => 'Voreinstellung für neue Verwendungsnachweise. Pro Angebot kannst du sie ändern; bestehende Nachweise bleiben, wie sie sind.',
        'logo' => 'Logo',
        'logo_hint' => 'Optionales Logo für die öffentliche Kanalliste. PNG, JPEG oder WebP, höchstens 512 KB. Ohne Logo wird ein neutrales Symbol angezeigt.',
        'relation_manager' => [
            'users' => [
                'title' => 'Zugewiesene Benutzer',
                'columns' => [
                    'channel' => 'Kanal',
                    'email' => 'E-Mail',
                    'verified' => 'Verifiziert',
                ],
            ],
        ],
    ],
];
