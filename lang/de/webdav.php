<?php

return [
    'guide' => [
        'heading' => 'So lädst du Videos per WebDAV hoch',
        'description' => 'WebDAV ist ein Netzlaufwerk: Du verbindest es einmal mit deinem Computer und kopierst dann ZIP-Archive einfach hinein.',
        'steps' => [
            'account' => 'Lege ein WebDAV-Konto an (Schaltfläche oben rechts in der Kontenübersicht) und merke dir Benutzername und Passwort.',
            'connect' => 'Verbinde die WebDAV-URL des Kontos als Netzlaufwerk, zum Beispiel unter Windows über "Netzlaufwerk verbinden", am Mac im Finder über "Gehe zu > Mit Server verbinden" oder mit einem Programm wie Cyberduck.',
            'zip' => 'Packe deine Videos zusammen mit einer CSV-Datei (zum Beispiel info.csv) in ein ZIP-Archiv. Die CSV-Datei ist optional, hilft aber, deine Clips gleich richtig zu beschreiben.',
            'upload' => 'Kopiere das ZIP-Archiv in das Netzlaufwerk. Es wird automatisch entpackt und die Videos erscheinen nach der Verarbeitung in deiner Videoübersicht.',
        ],
        'csv' => [
            'heading' => 'Aufbau der CSV-Datei',
            'intro' => 'Eine Zeile pro Video bzw. Clip. Die Spalten werden durch Semikolon (;) getrennt und müssen in genau dieser Reihenfolge stehen. Die erste Zeile ist eine Überschrift und wird nicht eingelesen. Speichere die Datei im Format UTF-8.',
            'columns' => [
                'column' => 'Spalte',
                'required' => 'Pflicht',
                'meaning' => 'Bedeutung',
                'example' => 'Beispiel',
            ],
            'yes' => 'ja',
            'no' => 'nein',
            'fields' => [
                'filename' => 'Genauer Dateiname des Videos im ZIP-Archiv, inklusive Endung.',
                'start' => 'Beginn der interessanten Stelle als MM:SS, H:MM:SS oder in Sekunden. Leer lassen für das ganze Video.',
                'end' => 'Ende der interessanten Stelle, gleiches Format wie start.',
                'note' => 'Freie Anmerkung zur Situation, die der Kanal sehen soll.',
                'bundle' => 'Gemeinsame Kennung für Videos, die zusammengehören, zum Beispiel Front- und Heckkamera derselben Situation.',
                'role' => 'Kameraposition innerhalb eines Bündels: F für Front, R für Heck.',
                'submitted_by' => 'Name, unter dem du als Einsender genannt werden möchtest.',
                'preferred_channel' => 'Optional der Name eines Kanals, der das Video bevorzugt erhalten soll.',
            ],
            'examples' => [
                'filename' => 'ampel_front_F.mp4',
                'start' => '00:50',
                'end' => '01:25',
                'note' => 'Rotlicht missachtet',
                'bundle' => 'ampel01',
                'role' => 'F',
                'submitted_by' => 'Max',
                'preferred_channel' => 'DashboardHeroes',
            ],
        ],
        'download' => 'Beispiel-CSV herunterladen',
        'example_file' => 'downloads/info-beispiel.csv',
    ],
];
