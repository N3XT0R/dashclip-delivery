<?php

declare(strict_types=1);

return [
    'navigation_label' => 'Webhooks',
    'model_label' => 'Webhook',
    'plural_model_label' => 'Webhooks',
    'subheading' => 'Deine eigenen Systeme werden benachrichtigt, sobald mit deinen Videos etwas passiert. Jede Benachrichtigung ist mit dem Geheimnis des Endpunkts signiert, fehlgeschlagene Zustellungen werden einige Male wiederholt.',
    'empty_state' => 'Lege eine HTTPS-Adresse an, um Benachrichtigungen zu Uploads, Verarbeitung und Downloads deiner Videos zu erhalten.',
    'no_deliveries' => 'Noch nichts gesendet',
    'fields' => [
        'url' => 'Adresse des Endpunkts',
        'url_helper' => 'Eine aus dem Internet erreichbare HTTPS-Adresse. Adressen in privaten Netzen werden nicht aufgerufen.',
        'events' => 'Ereignisse',
        'is_active' => 'Aktiv',
        'last_delivery' => 'Letzte Zustellung',
        'custom_secret' => 'Eigenes Geheimnis (optional)',
        'custom_secret_helper' => 'Für empfangende Systeme, die ein selbst gewähltes HMAC-Geheimnis erwarten. Mindestens 32 Zeichen ohne Leerzeichen. Leer lassen, dann wird ein sicheres Geheimnis erzeugt.',
    ],
    'events' => [
        'video_upload_completed' => 'Upload abgeschlossen',
        'video_processing_status_changed' => 'Verarbeitungsstatus geändert',
        'video_downloaded' => 'Video von einem Kanal heruntergeladen',
        'webhook_test' => 'Testereignis',
    ],
    'delivery_status' => [
        'pending' => 'Ausstehend',
        'succeeded' => 'Zugestellt',
        'failed' => 'Fehlgeschlagen',
    ],
    'deliveries' => [
        'time' => 'Zeit',
        'event' => 'Ereignis',
        'status' => 'Status',
        'attempts' => 'Versuche',
        'response' => 'Antwort',
    ],
    'actions' => [
        'deliveries' => 'Zustellungen',
        'secret' => 'Geheimnis anzeigen',
        'send_test' => 'Testereignis senden',
        'rotate_secret' => 'Neues Geheimnis',
        'rotate_secret_description' => 'Das bisherige Geheimnis gilt sofort nicht mehr. Gib ein eigenes ein oder lass das Feld leer, dann wird eines erzeugt. Hinterlege das neue in deinem empfangenden System.',
        'close' => 'Schließen',
    ],
    'secret' => [
        'intro' => 'Halte dieses Geheimnis privat. Es signiert jede Benachrichtigung an diesen Endpunkt.',
        'verify_heading' => 'So prüfst du eine Benachrichtigung',
        'verify_step_header' => 'Zeitstempel und Signatur aus dem Header lesen',
        'verify_step_compute' => 'Die Signatur aus dem unveränderten Anfrage-Body berechnen:',
        'verify_step_compare' => 'Beide Signaturen zeitkonstant vergleichen und alte Zeitstempel ablehnen, etwa älter als fünf Minuten.',
        'verify_step_dedupe' => 'Wiederholungen tragen dieselbe Ereignis-ID. Jede ID nur einmal verarbeiten, sie steht im Header',
    ],
    'test' => [
        'heading' => 'Testereignis senden',
        'description' => 'Sendet sofort eine Benachrichtigung an diesen Endpunkt, auch wenn er inaktiv ist oder das Ereignis nicht abonniert hat. So kannst du dein System beim Anbinden mit jedem Ereignis ausprobieren.',
        'event' => 'Ereignis simulieren',
        'submit' => 'Jetzt senden',
        'payload_heading' => 'Gesendeter Inhalt',
        'payload_hint' => 'Beispieldaten in der echten Form. Das Feld "test": true kennzeichnet Testsendungen, ID und Zeitpunkt sind bei jeder Sendung neu. Der Versuch erscheint unter "Zustellungen" und wird nicht wiederholt.',
        'succeeded' => 'Zugestellt, dein Endpunkt antwortete mit HTTP :status',
        'failed' => 'Zustellung fehlgeschlagen',
    ],
    'validation' => [
        'url' => 'Gib eine absolute HTTPS-Adresse ohne Benutzername, Passwort oder Leerzeichen ein.',
        'custom_secret' => 'Das Geheimnis darf keine Leerzeichen enthalten.',
    ],
    'notifications' => [
        'secret_rotated' => 'Neues Geheimnis erstellt',
    ],
];
