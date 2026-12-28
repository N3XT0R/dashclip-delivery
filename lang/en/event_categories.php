<?php

declare(strict_types=1);

return [
    'singular' => 'Category',
    'plural' => 'Categories',
    'fields' => [
        'name_de' => 'Name (German)',
        'name_en' => 'Name (English)',
        'slug' => 'Short name',
        'is_active' => 'Selectable',
        'clips' => 'Clips',
    ],
    'hints' => [
        'upload' => 'Optional: what does the video show? Channels can filter their offers by it.',
        'slug' => 'Lower case letters, digits and hyphens. The API uses it to choose the category.',
        'is_active' => 'When switched off, the category can no longer be chosen but stays visible on existing clips.',
    ],
];
