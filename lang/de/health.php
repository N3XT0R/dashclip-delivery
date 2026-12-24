<?php

return [
    'title' => 'Systemzustand',
    'measured_at' => 'Gemessen am :time. Die Werte werden beim Öffnen der Seite gelesen.',
    'unavailable' => 'nicht messbar',
    'not_recorded' => 'noch nicht aufgezeichnet',
    'status' => [
        'ok' => 'In Ordnung',
        'failed' => 'Fehlgeschlagen',
        'overdue' => 'Überfällig',
        'unknown' => 'Unbekannt',
    ],
    'processes' => [
        'heading' => 'Geplante Prozesse',
        'description' => 'Ein Prozess ist überfällig, wenn sein vorletzter Termin keinen erfolgreichen Lauf hinterlassen hat oder der letzte Termin länger als eine Stunde zurückliegt, ohne dass ein Lauf erfolgreich war.',
        'task' => 'Prozess',
        'status' => 'Zustand',
        'due_at' => 'Letzter Termin',
        'succeeded_at' => 'Letzter Erfolg',
        'next_step' => 'Nächster Prüfschritt',
        'failed_at' => 'Fehler am :time',
    ],
    'hints' => [
        'ok' => '',
        'failed' => 'Im Fehlerprotokoll die Ursache des letzten Laufs nachsehen. Nach der Behebung steht der Prozess mit dem nächsten erfolgreichen Lauf wieder auf "In Ordnung".',
        'overdue' => 'Prüfen, ob der Zeitplaner auf dem Server regelmäßig gestartet wird, und im Fehlerprotokoll nach Meldungen zu diesem Prozess suchen.',
        'unknown' => 'Seit dieser Ansicht wurde noch kein Lauf aufgezeichnet. Nach dem nächsten Termin erscheint hier ein Zustand.',
        'failed_jobs' => 'Fehlgeschlagene Aufgaben im Job-Dashboard ansehen, die Ursache beheben und sie dort erneut starten.',
        'disk_full' => 'Ein Speicherziel ist fast voll. Alte ZIP-Dateien und gelöschte Videos aufräumen oder den Speicher erweitern.',
    ],
    'queue' => [
        'heading' => 'Warteschlange',
        'pending' => 'Wartende Aufgaben',
        'failed' => 'Fehlgeschlagene Aufgaben',
    ],
    'disks' => [
        'heading' => 'Speicher',
        'usage' => ':percent % belegt, :free von :total frei',
    ],
];
