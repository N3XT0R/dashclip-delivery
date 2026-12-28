<?php

declare(strict_types=1);

return [
    'review' => [
        'start' => 'Angebote sichten',
        'position' => 'Angebot :position von :total',
        'previous' => 'Zurück',
        'next' => 'Weiter',
        'play' => 'Wiedergabe / Pause',
        'space' => 'Leertaste',
        'select' => 'Für ZIP auswählen',
        'remove' => 'Aus Auswahl entfernen',
        'return' => 'Zurückgeben',
        'zip' => 'ZIP anfordern',
        'close' => 'Sichtung beenden',
    ],
    'usage' => [
        'heading' => 'Verwendet in',
        'reference' => 'Verwendungsbezug',
        'video_url' => 'Video-URL',
        'edit' => 'Verwendungsnachweis bearbeiten',
        'share' => 'Für den Einsender sichtbar',
        'share_hint' => 'Der Einsender sieht Bezug und Link im Videoverlauf und wird einmal benachrichtigt.',
        'reference_too_long' => 'Der Verwendungsbezug darf höchstens 255 Zeichen enthalten.',
        'url_too_long' => 'Die Video-URL darf höchstens 2048 Zeichen enthalten.',
        'invalid_url' => 'Bitte eine absolute HTTPS-URL mit Host, ohne Zugangsdaten oder Leerzeichen eingeben.',
        'not_editable' => 'Nur heruntergeladene Angebote können bearbeitet werden.',
    ],
    'title' => 'Meine Angebote',
    'navigation_label' => 'Meine Angebote',
    'navigation_group' => 'Media',
    'notifications' => [
        'note_updated' => [
            'title' => 'Kommentar gespeichert',
        ],
    ],
    'tabs' => [
        'available' => 'Verfügbar',
        'downloaded' => 'Heruntergeladen',
        'expired' => 'Abgelaufen',
        'returned' => 'Zurückgewiesen',
    ],
    'stats' => [
        'available' => [
            'label' => 'Verfügbare Angebote',
            'downloaded_from_available' => 'Bereits geladen',
            'avg_validity_days' => 'Ø Gültigkeit (Tage)',
        ],
        'downloaded' => [
            'label' => 'Heruntergeladen',
            'total' => 'Gesamt',
            'avg_download_days_ago' => 'Ø vor Tagen',
        ],
        'expired' => [
            'label' => 'Abgelaufen',
            'total' => 'Gesamt',
            'downloaded_count' => 'Davon geladen',
            'missed_count' => 'Verpasst',
        ],
    ],

    'table' => [
        'filters' => [
            'watchlist' => 'Nur Merkliste',
            'duration_min' => 'Dauer ab',
            'duration_max' => 'Dauer bis',
            'size_min' => 'Größe ab',
            'size_max' => 'Größe bis',
            'uploader' => 'Einsender',
            'offered_from' => 'Angeboten ab',
            'offered_until' => 'Angeboten bis',
            'note' => 'Eigene Notiz enthält',
            'units' => [
                'seconds' => 'Sekunden',
                'megabytes' => 'MB',
            ],
        ],
        'columns' => [
            'video_title' => 'Video',
            'uploader' => 'Von Uploader',
            'valid_until' => 'Gültig bis',
            'remaining_days' => 'Noch :days Tage',
            'remaining_hours' => 'Noch :hours Stunden',
            'status' => 'Status',
            'offered_at' => 'Angeboten am',
            'downloaded_at' => 'Heruntergeladen am',
            'expired_at' => 'Abgelaufen am',
            'returned_at' => 'Zurückgewiesen am',
            'was_downloaded' => 'Heruntergeladen?',
            'return_reason' => 'Grund',
            'no_longer_available' => 'nicht mehr verfügbar',
        ],
        'status_badges' => [
            'available' => 'Verfügbar',
            'downloaded' => 'Heruntergeladen',
            'yes' => 'Ja',
            'no' => 'Nein',
        ],
        'actions' => [
            'watchlist_add' => 'Merken',
            'watchlist_remove' => 'Von Merkliste entfernen',
            'view_details' => 'Details',
            'download' => 'Herunterladen',
            'download_again' => 'Erneut laden',
            'return_offer' => 'Zurückweisen',
            'save_notes' => 'Kommentar speichern',
        ],
        'bulk_actions' => [
            'download_all' => 'Alle herunterladen',
            'download_selected' => 'Auswahl herunterladen',
            'return_selected' => 'Auswahl zurückweisen',
            'return_selected_notification' => 'Ausgewählte Angebote wurden zurückgewiesen.',
        ],
        'empty_state' => [
            'heading' => 'Keine Angebote vorhanden',
            'description' => 'Sobald Videos für Sie verfügbar sind, erscheinen sie hier.',
        ],
    ],

    'modal' => [
        'title' => 'Video-Details',
        'metadata' => [
            'heading' => 'Metadaten',
            'file_size' => 'Dateigröße',
            'duration' => 'Länge',
            'filename' => 'Dateiname',
        ],
        'note' => [
            'heading' => 'Nachricht an den Einsender',
            'label' => 'Kommentar vom Kanalbetreiber',
            'placeholder' => 'Geben Sie hier Ihren Kommentar ein...',
            'helper_text' => 'Dieser Kommentar wird zusammen mit dem Angebot gespeichert und dem Einsender angezeigt.',
        ],
        'clips' => [
            'heading' => 'Clip-Informationen',
            'role' => 'Rolle',
            'timing' => 'Timing',
            'submitter' => 'Einsender',
            'notes' => 'Notizen',
            'no_clips' => 'Keine Clips vorhanden',
        ],
        'preview' => [
            'heading' => 'Vorschau',
            'not_available' => 'Keine Vorschau verfügbar',
        ],
    ],
    'messages' => [
        'no_videos_downloaded' => 'Sie haben noch keine Videos heruntergeladen.',
        'no_expired_offers' => 'Sie haben keine abgelaufenen Angebote.',
        'no_returned_offers' => 'Sie haben keine zurückgewiesenen Angebote.',
    ],
    'offer' => 'Angebot',
    'offers' => 'Angebote',
    'export' => [
        'gone' => [
            'title' => 'Download abgelaufen',
            'body' => 'Dieser Download steht nicht mehr bereit. Vorbereitete Downloads werden nach einem Tag'
                .' entfernt. Starten Sie den Download unter „Meine Angebote“ einfach'
                .' neu.',
            'back' => 'Zu meinen Angeboten',
        ],
        'submit' => 'Download vorbereiten',
        'column_video' => 'Video',
        'download' => 'ZIP herunterladen',
        'completed' => [
            'title' => 'Download bereit',
            'ready' => ':ready Video ist bereit.|:ready von :total Videos sind bereit.',
            'skipped' => ':count Video war nicht verfügbar und wurde übersprungen.|:count Videos waren nicht'
                .' verfügbar und wurden übersprungen.',
        ],
        'failed' => [
            'title' => 'Download nicht möglich',
            'body' => 'Keines der ausgewählten Videos war verfügbar. Bitte versuchen Sie es später erneut.',
        ],
    ],
];
