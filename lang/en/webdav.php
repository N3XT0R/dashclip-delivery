<?php

return [
    'guide' => [
        'heading' => 'How to upload videos via WebDAV',
        'description' => 'WebDAV works like a network drive: connect it to your computer once, then simply copy ZIP archives into it.',
        'steps' => [
            'account' => 'Create a WebDAV account (button at the top right of the account overview) and note its username and password.',
            'connect' => 'Connect the account\'s WebDAV URL as a network drive, for example on Windows via "Map network drive", on a Mac in Finder via "Go > Connect to Server" or with an app such as Cyberduck.',
            'zip' => 'Pack your videos together with a CSV file (for example info.csv) into a ZIP archive. The CSV file is optional but lets you describe your clips right away.',
            'upload' => 'Copy the ZIP archive into the network drive. It is unpacked automatically and the videos appear in your video overview once processed.',
        ],
        'csv' => [
            'heading' => 'CSV file layout',
            'intro' => 'One line per video or clip. Columns are separated by semicolons (;) and must appear in exactly this order. The first line is a header and is not imported. Save the file as UTF-8.',
            'columns' => [
                'column' => 'Column',
                'required' => 'Required',
                'meaning' => 'Meaning',
                'example' => 'Example',
            ],
            'yes' => 'yes',
            'no' => 'no',
            'fields' => [
                'filename' => 'Exact file name of the video inside the ZIP archive, including its extension.',
                'start' => 'Start of the relevant part as MM:SS, H:MM:SS or in seconds. Leave empty for the whole video.',
                'end' => 'End of the relevant part, same format as start.',
                'note' => 'Free note about the situation for the channel to read.',
                'bundle' => 'Shared identifier for videos that belong together, for example front and rear camera of the same situation.',
                'role' => 'Camera position within a bundle: F for front, R for rear.',
                'submitted_by' => 'Name you want to be credited with as the submitter.',
                'preferred_channel' => 'Optionally the name of a channel that should preferably receive the video.',
            ],
            'examples' => [
                'filename' => 'traffic_light_front_F.mp4',
                'start' => '00:50',
                'end' => '01:25',
                'note' => 'Ran a red light',
                'bundle' => 'light01',
                'role' => 'F',
                'submitted_by' => 'Alex',
                'preferred_channel' => 'DashboardHeroes',
            ],
        ],
        'download' => 'Download example CSV',
        'example_file' => 'downloads/info-example.csv',
    ],
];
