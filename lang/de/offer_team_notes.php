<?php

declare(strict_types=1);

return [
    'action' => 'Team-Notizen',
    'heading' => 'Team-Notizen',
    'description' => 'Nur Personen mit Zugriff auf diesen Kanal sehen diese Notizen. Notizen und Bewertungen ändern weder das Angebot noch seine Frist.',
    'submit' => 'Notiz hinzufügen',
    'column' => 'Team',
    'notes_heading' => 'Kommentare und Bewertungen',
    'no_notes' => 'Noch keine Notizen.',
    'watchlist_heading' => 'Gemeinsame Merkliste',
    'no_watchlist_history' => 'Noch niemand hat dieses Angebot auf die Merkliste gesetzt.',
    'watchlist_added' => 'Auf die Merkliste gesetzt',
    'watchlist_removed' => 'Von der Merkliste genommen',
    'by' => 'von :name',
    'former_member' => 'ehemaliges Mitglied',
    'rating_aria' => 'Mit :rating von 5 bewertet',
    'saved' => 'Notiz hinzugefügt',
    'access_denied' => 'Du hast keinen Zugriff mehr auf diesen Kanal.',
    'fields' => [
        'body' => 'Kommentar',
        'rating' => 'Bewertung',
        'no_rating' => 'Keine Bewertung',
    ],
    'validation' => [
        'empty' => 'Gib einen Kommentar ein oder wähle eine Bewertung.',
        'too_long' => 'Der Kommentar darf höchstens 2000 Zeichen lang sein.',
        'rating' => 'Wähle eine Bewertung von einem bis fünf Sternen.',
    ],
];
