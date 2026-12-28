<?php

declare(strict_types=1);

return [
    'title' => 'Erklärung zur Barrierefreiheit',
    'description' => 'Wie barrierefrei DashClip Delivery ist, was noch fehlt und wie du uns Barrieren melden kannst.',
    'intro' => 'DashClip Delivery soll für alle nutzbar sein, auch mit Tastatur, Screenreader oder starker Vergrößerung. Maßstab sind die Web Content Accessibility Guidelines (WCAG) 2.2, Stufe AA.',
    'status' => [
        'heading' => 'Stand',
        'text' => 'Die Website und das Portal erfüllen diese Anforderungen teilweise. Grundlage ist eine eigene Prüfung vom 28. Dezember 2026, keine externe Zertifizierung. Bei jeder Änderung prüft ein automatischer Test die öffentlichen Seiten.',
    ],
    'limits' => [
        'heading' => 'Bekannte Einschränkungen',
        'items' => [
            'Hochgeladene Videos haben in der Regel weder Untertitel noch eine Beschreibung der Bilder.',
            'Das Spiel auf der Seite „Game“ ist auf schnelle Reaktionen ausgelegt. Es ist für keine Funktion der Plattform nötig.',
            'Einige rechtliche und technische Texte gibt es nur in einer Sprache.',
            'Ein vollständiger Test mit verschiedenen Screenreadern steht noch aus.',
        ],
    ],
    'contact' => [
        'heading' => 'Barriere melden',
        'text' => 'Kommst du an einer Stelle nicht weiter? Melde dich über die Kontaktdaten im :imprint. Beschreibe möglichst die Seite und das verwendete Hilfsmittel.',
    ],
];
