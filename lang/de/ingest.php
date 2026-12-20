<?php

return [
    'problems' => [
        'all' => 'Alle Videos',
        'failed' => 'Fehlgeschlagen',
        'running' => 'Verarbeitung seit mindestens :hours Std.',
        'pending' => 'Nicht gestartet seit mindestens :hours Std.',
        'waiting' => 'Ohne erstes Angebot seit mindestens :days Tagen',
        'updated' => 'Letzte Änderung',
        'last_step' => 'Letzter Schritt beendet am :time',
        'age' => 'Ohne Änderung seit',
        'ages' => [24 => 'Mindestens 24 Stunden', 168 => 'Mindestens 7 Tage', 720 => 'Mindestens 30 Tage'],
        'attempts' => 'Versuche: :count',
        'repeated' => 'Wiederholt fehlgeschlagen',
        'unknown' => 'Kein Verarbeitungsschritt erfasst',
        'hints' => [
            'validate_input_file' => 'Lesbarkeit und Format der Quelldatei prüfen.',
            'lookup_and_update_video_hash' => 'Zugriff auf die Quelldatei zur Prüfsummenberechnung prüfen.',
            'generate_preview_for_clips' => 'Clipausschnitt und Vorschauerzeugung prüfen.',
            'upload_video_to_dropbox' => 'Speicherverbindung und freien Platz prüfen.',
        ],
    ],

    'status' => [
        'heading' => 'Ingest-Status',
        'description' => 'Status der Videoverarbeitung und ihrer Pipeline-Schritte.',
        'progress' => 'Ingest-Fortschritt',
        'progress_label' => ':completed/:total abgeschlossen (:percent%)',
        'current_step' => 'Aktueller Schritt: :step',
        'no_active_step' => 'Kein aktiver Schritt',
        'current' => 'aktuell',
        'unknown' => 'Unbekannt',
    ],

    'step_status' => [
        'pending' => 'Ausstehend',
        'running' => 'Läuft',
        'completed' => 'Abgeschlossen',
        'failed' => 'Fehlgeschlagen',
    ],

    'steps' => [
        'validate_input_file' => 'Überprüfung der Dateiintegrität',
        'lookup_and_update_video_hash' => 'Video-Hash berechnen und aktualisieren',
        'censor_video' => 'Kennzeichen unkenntlich machen',
        'generate_preview_for_clips' => 'Vorschau für Clips erzeugen',
        'upload_video_to_dropbox' => 'Video zum Storage hochladen',
    ],
];
