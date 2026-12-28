<?php

declare(strict_types=1);

return [
    'singular' => 'Kategorie',
    'plural' => 'Kategorien',
    'fields' => [
        'name_de' => 'Name (Deutsch)',
        'name_en' => 'Name (Englisch)',
        'slug' => 'Kurzname',
        'is_active' => 'Auswählbar',
        'clips' => 'Clips',
    ],
    'hints' => [
        'upload' => 'Optional: Was ist zu sehen? Kanäle können ihre Angebote danach filtern.',
        'slug' => 'Kleinbuchstaben, Ziffern und Bindestriche. Damit wird die Kategorie über die API gewählt.',
        'is_active' => 'Ausgeschaltet lässt sich die Kategorie nicht mehr wählen, bleibt aber an vorhandenen Clips sichtbar.',
    ],
];
