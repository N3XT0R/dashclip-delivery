<?php

return [
    'wait' => [
        'heading' => 'Verarbeitung abgeschlossen · Warten auf das erste Angebot',
        'since' => 'Dein Video wartet seit dem :time Uhr auf die Verteilung.',
        'checked' => 'Zuletzt geprüft am :time Uhr.',
        'waiting' => 'Beim letzten Lauf waren alle Plätze vergeben.',
        'deferred' => 'Dein Wunschkanal konnte das Video beim letzten Lauf nicht annehmen.',
        'skipped' => 'Beim letzten Lauf konnte kein passender Kanal das Video annehmen.',
        'failed' => 'Die Verteilung konnte dein Video beim letzten Lauf nicht berücksichtigen.',
        'unknown' => 'Für dein Video liegt noch kein Wartegrund vor.',
        'next' => 'Der nächste reguläre Lauf ist für den :time geplant. Ein Angebot ist dabei nicht garantiert.',
    ],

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
        'attempts' => 'Versuche: :count von :max',
        'retry_states' => [
            'exhausted' => 'Automatische Wiederholungen ausgeschöpft',
            'permanent' => 'Dauerhafter Fehler, keine automatische Wiederholung',
        ],
        'retry' => [
            'label' => 'Erneut verarbeiten',
            'description' => 'Erst die Ursache beheben. Der Schritt bekommt dann wieder alle automatischen Versuche, bereits abgeschlossene Schritte bleiben erhalten.',
            'done' => 'Die Verarbeitung wurde neu gestartet.',
        ],
        'repeated' => 'Wiederholt fehlgeschlagen',
        'unknown' => 'Kein Verarbeitungsschritt erfasst',
        'hints' => [
            'validate_input_file' => 'Lesbarkeit und Format der Quelldatei prüfen.',
            'lookup_and_update_video_hash' => 'Zugriff auf die Quelldatei zur Prüfsummenberechnung prüfen.',
            'detect_similar_videos' => 'Lesbarkeit der Videodatei prüfen; diese Prüfung hält die Verarbeitung nie auf.',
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
        'detect_similar_videos' => 'Nach ähnlichen Videos suchen',
        'generate_preview_for_clips' => 'Vorschau für Clips erzeugen',
        'upload_video_to_dropbox' => 'Video zum Storage hochladen',
    ],
];
