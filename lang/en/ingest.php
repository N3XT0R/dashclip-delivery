<?php

return [
    'problems' => [
        'all' => 'All videos',
        'failed' => 'Failed',
        'running' => 'Processing for at least :hours hours',
        'pending' => 'Not started for at least :hours hours',
        'waiting' => 'No first offer for at least :days days',
        'updated' => 'Last update',
        'last_step' => 'Last step ended at :time',
        'age' => 'Time since last update',
        'ages' => [24 => 'At least 24 hours', 168 => 'At least 7 days', 720 => 'At least 30 days'],
        'attempts' => 'Attempts: :count',
        'repeated' => 'Failed repeatedly',
        'unknown' => 'No processing step recorded',
        'hints' => [
            'validate_input_file' => 'Check the source file format and readability.',
            'lookup_and_update_video_hash' => 'Check source file access for checksum calculation.',
            'generate_preview_for_clips' => 'Check the clip range and preview generation.',
            'upload_video_to_dropbox' => 'Check the storage connection and available space.',
        ],
    ],

    'status' => [
        'heading' => 'Ingest status',
        'description' => 'Status of the video processing pipeline and its steps.',
        'progress' => 'Ingest progress',
        'progress_label' => ':completed/:total completed (:percent%)',
        'current_step' => 'Current step: :step',
        'no_active_step' => 'No active step',
        'current' => 'current',
        'unknown' => 'Unknown',
    ],

    'step_status' => [
        'pending' => 'Pending',
        'running' => 'Running',
        'completed' => 'Completed',
        'failed' => 'Failed',
    ],

    'steps' => [
        'validate_input_file' => 'Checking file integrity',
        'lookup_and_update_video_hash' => 'Calculate and update video hash',
        'censor_video' => 'Blur number plates',
        'generate_preview_for_clips' => 'Generate preview for clips',
        'upload_video_to_dropbox' => 'Upload video to storage',
    ],
];
