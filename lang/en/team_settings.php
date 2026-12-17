<?php

declare(strict_types=1);

return [
    'title' => 'Settings',
    'description' => 'Off by default. Applies to future uploads by this team.',
    'censor_license_plates' => [
        'label' => 'Blur number plates',
        'description' => 'Number plates that are found are blurred before the video is offered. '
            . 'The original is kept. The detection is a help, not a guarantee, and a plate can '
            . 'slip through.',
    ],
    'censor_faces' => [
        'label' => 'Blur faces',
        'description' => 'Faces that are found are blurred before the video is offered.',
    ],
];
