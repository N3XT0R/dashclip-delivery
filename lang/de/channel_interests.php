<?php

declare(strict_types=1);

return [
    'heading' => 'Interessenprofil',
    'description' => 'Sag uns, welche Clips zu deinem Kanal passen. Ohne Angaben bekommst du Angebote wie bisher.',
    'preferred' => 'Bevorzugte Kategorien',
    'preferred_hint' => 'Passende Videos werden dir eher angeboten. Deine Quote und die faire Verteilung bleiben bestehen.',
    'excluded' => 'Ausgeschlossene Kategorien',
    'excluded_hint' => 'Videos mit diesen Kategorien werden dir nicht angeboten, auch nicht als Wunschkanal.',
    'min_seconds' => 'Clips ab (Sekunden)',
    'max_seconds' => 'Clips bis (Sekunden)',
    'overlap' => 'Eine Kategorie kann nicht zugleich bevorzugt und ausgeschlossen sein.',
    'max_too_small' => 'Die Höchstlänge muss mindestens so groß wie die Mindestlänge sein.',
    'preview' => [
        'action' => 'Wirkung prüfen',
        'title' => 'Probelauf mit den aktuell wartenden Videos',
        'result' => 'Mit dem gespeicherten Profil bekämst du :current Angebote, mit dem eingegebenen :scenario. Es wurde nichts gespeichert. Der nächste echte Lauf lost neu und kann abweichen.',
        'too_many' => 'Du hast gerade mehrere Probeläufe gestartet. Bitte versuche es in ein paar Minuten wieder.',
    ],
];
