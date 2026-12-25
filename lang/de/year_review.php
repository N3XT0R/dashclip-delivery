<?php

declare(strict_types=1);

return [
    'navigation_label' => 'Jahresrückblick',
    'title' => 'Mein Jahr :year',
    'year' => 'Jahr',
    'metrics' => [
        'submitted' => 'Eingereichte Videos',
        'channels' => 'Erreichte Kanäle',
        'downloaded' => 'Videos mit Download',
    ],
    'months' => [
        'heading' => 'Pro Monat',
        'month' => 'Monat',
        'names' => [
            1 => 'Januar',
            2 => 'Februar',
            3 => 'März',
            4 => 'April',
            5 => 'Mai',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'August',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Dezember',
        ],
    ],
    'channel_line' => ':offered angeboten, :downloaded heruntergeladen',
    'empty' => 'Für :year gibt es in diesem Team noch keine eingereichten, angebotenen oder heruntergeladenen Videos. Wähle ein anderes Jahr oder wechsle das Team.',
    'counting' => 'Gezählt werden deine Videos im gewählten Team. Ein Video zählt im Jahr und Monat, in dem es eingereicht, angeboten oder heruntergeladen wurde; wurde es mehrfach heruntergeladen, zählt es pro Monat und im Jahr nur einmal. Ein im Dezember eingereichtes Video, das im Januar heruntergeladen wurde, zählt also in beiden Jahren. Die Zahlen stimmen mit deiner Statistik für dasselbe Kalenderjahr überein. Dieser Rückblick ist nur für dich sichtbar.',
    'publications' => 'Veröffentlichungen zählen wir erst, wenn Kanäle die Verwendung eines Clips bestätigen können. Ein Download bedeutet nicht, dass das Video veröffentlicht wurde.',
];
