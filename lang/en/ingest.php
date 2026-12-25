<?php

return [
    'wait' => [
        'heading' => 'Processing complete · Waiting for the first offer',
        'since' => 'Your video has been waiting for distribution since :time.',
        'checked' => 'Last checked on :time.',
        'waiting' => 'All places were taken in the last run.',
        'deferred' => 'Your preferred channel could not take the video in the last run.',
        'skipped' => 'No eligible channel could take the video in the last run.',
        'failed' => 'The last distribution run could not process your video.',
        'unknown' => 'No reason for the wait has been recorded yet.',
        'next' => 'The next regular run is scheduled for :time. An offer is not guaranteed.',
    ],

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
        'attempts' => 'Attempts: :count of :max',
        'retry_states' => [
            'exhausted' => 'Automatic retries used up',
            'permanent' => 'Permanent failure, no automatic retry',
        ],
        'retry' => [
            'label' => 'Process again',
            'description' => 'Fix the cause first. The step then gets all automatic attempts back, completed steps are kept.',
            'done' => 'Processing was started again.',
        ],
        'repeated' => 'Failed repeatedly',
        'unknown' => 'No processing step recorded',
        'hints' => [
            'validate_input_file' => 'Check the source file format and readability.',
            'lookup_and_update_video_hash' => 'Check source file access for checksum calculation.',
            'detect_similar_videos' => 'Check that the video file can be read; this check never blocks processing.',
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
        'detect_similar_videos' => 'Look for similar videos',
        'generate_preview_for_clips' => 'Generate preview for clips',
        'upload_video_to_dropbox' => 'Upload video to storage',
    ],
];
