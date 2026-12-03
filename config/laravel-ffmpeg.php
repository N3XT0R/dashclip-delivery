<?php

return [
    'ffmpeg' => [
        'binaries' => env('FFMPEG_BINARIES', '/usr/bin/ffmpeg'),

        'threads' => 12,   // set to false to omit the default -threads option
    ],

    'ffprobe' => [
        'binaries' => env('FFPROBE_BINARIES', '/usr/bin/ffprobe'),
    ],

    // laravel-ffmpeg 9 requires FFmpeg and FFprobe 9.0 or later with matching versions.
    // FFMPEG_VERIFY_VERSION=false skips the check for older builds (not supported by the package).
    'verify_version' => env('FFMPEG_VERIFY_VERSION', true),

    // Only allow the package's curated FFmpeg options (see PreviewService for the mapping of the config args).
    'restrict_options' => true,

    'timeout' => 3600,

    // How many seconds a process may run without output (null = no limit).
    'idle_timeout' => null,

    'queue' => [
        'connection' => null,
        'queue' => null,
        'tries' => 1,
        'backoff' => 0,
        'timeout' => null,
    ],

    'enable_events' => env('FFMPEG_ENABLE_EVENTS', true),

    'redact_credentials' => env('FFMPEG_REDACT_CREDENTIALS', false),

    // Every operation creates its own laravel-ffmpeg-* workspace directory below this root.
    'temporary_files_root' => env('FFMPEG_TEMPORARY_FILES_ROOT', storage_path('app/ffmpeg-tmp')),
];
