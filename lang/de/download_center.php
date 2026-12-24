<?php

declare(strict_types=1);

return [
    'title' => 'Download-Center',
    'heading' => 'Meine ZIP-Aufträge',
    'retention' => 'ZIPs sind ab Anforderung einen Tag verfügbar. Der Auftrag bleibt einen weiteren Tag sichtbar.',
    'empty' => 'Keine ZIP-Aufträge in den letzten zwei Tagen',
    'archive' => 'Archiv',
    'created' => 'Angefordert am',
    'expires' => 'Downloadfrist',
    'status' => 'Status',
    'packed' => 'Im ZIP',
    'skipped' => 'Übersprungen',
    'contents' => 'Inhalt anzeigen',
    'removed' => 'Angebot nicht mehr vorhanden',
    'retry' => 'Erneut anfordern',
    'confirm' => 'Wir prüfen deine ursprüngliche Auswahl erneut. Nur noch verfügbare Videos kommen ins neue ZIP.',
    'unavailable' => 'Kein Video dieser Auswahl ist noch verfügbar. Prüfe „Meine Angebote“.',
    'states' => [
        'preparing' => 'In Vorbereitung',
        'ready' => 'Bereit',
        'partial' => 'Teilweise bereit',
        'failed' => 'Fehlgeschlagen',
        'expired' => 'Abgelaufen',
    ],
    'hints' => [
        'preparing' => 'Diese Liste aktualisiert sich automatisch.',
        'ready' => 'Alle Videos wurden gepackt.',
        'partial' => 'Unter „Inhalt anzeigen“ siehst du die fehlenden Videos.',
        'failed' => 'Kein ZIP erstellt. Versuche es erneut oder prüfe „Meine Angebote“.',
        'expired' => 'Das ZIP ist nicht mehr verfügbar. Fordere die Auswahl erneut an.',
    ],
];
