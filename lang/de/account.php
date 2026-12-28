<?php

declare(strict_types=1);

return [
    'title' => 'Meine Daten',
    'description' => 'Lade herunter, was wir über dich gespeichert haben, oder lösche dein Konto.',
    'export' => [
        'action' => 'Daten exportieren',
        'description' => 'Wir stellen deine Kontodaten, Teams, Videos mit Beschreibung und Verlauf sowie Angebote und Downloads als JSON und CSV zusammen. Sobald alles bereit ist, bekommst du einen Link per E-Mail und im Portal.',
        'started' => 'Dein Export wird vorbereitet. Wir schicken dir den Link, sobald er bereit ist.',
        'ready' => [
            'title' => 'Dein Datenexport ist bereit',
            'body' => 'Der Link gilt :hours Stunden.',
            'action' => 'Herunterladen',
        ],
    ],
    'delete' => [
        'action' => 'Konto löschen',
        'heading' => 'Konto endgültig löschen?',
        'confirm' => 'Konto endgültig löschen',
        'consequences' => [
            'Dein Zugang, deine Einstellungen und deine persönlichen Angaben werden sofort entfernt. Das lässt sich nicht rückgängig machen.',
            'Videos ohne laufendes Angebot werden gelöscht, ihre Dateien nach der üblichen Aufbewahrungsfrist.',
            'Laufende Angebote gelten bis zu ihrer Frist weiter. Lädt kein Kanal das Video herunter, wird es danach gelöscht.',
            'Videos, die ein Kanal schon heruntergeladen hat, kann er weiter verwenden. Dein Name steht nicht mehr dabei.',
            'Videos in Teams, die anderen gehören, bleiben dort ohne deinen Namen. Diese Teams verlässt du.',
            'Verwaltest du einen Kanal, bleibt der Kanal bestehen. Soll er auch weg, sag uns vorher Bescheid.',
            'Wenn du deine Daten behalten möchtest, exportiere sie vorher.',
        ],
        'method' => 'Womit möchtest du bestätigen?',
        'password' => 'Aktuelles Passwort',
        'done' => 'Dein Konto wurde gelöscht.',
        'errors' => [
            'administrator' => 'Administratorkonten können nicht selbst gelöscht werden. Gib zuerst die Administratorrolle ab.',
            'teams' => 'Dir gehören noch Teams mit weiteren Mitgliedern. Übergib die Inhaberschaft auf der Seite „Teammitglieder“ oder entferne die anderen Mitglieder:',
        ],
    ],
];
