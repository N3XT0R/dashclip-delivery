<?php

return [
    'title' => 'System health',
    'measured_at' => 'Measured on :time. The values are read when the page opens.',
    'unavailable' => 'not measurable',
    'not_recorded' => 'not recorded yet',
    'status' => [
        'ok' => 'OK',
        'failed' => 'Failed',
        'overdue' => 'Overdue',
        'unknown' => 'Unknown',
    ],
    'processes' => [
        'heading' => 'Scheduled processes',
        'description' => 'A process is overdue when the due time before the last one left no successful run, or the last due time is more than an hour ago without a successful run.',
        'task' => 'Process',
        'status' => 'State',
        'due_at' => 'Last due',
        'succeeded_at' => 'Last success',
        'next_step' => 'Next check',
        'failed_at' => 'Failed on :time',
    ],
    'hints' => [
        'ok' => '',
        'failed' => 'Look up the cause of the last run in the error log. Once fixed, the process returns to "OK" with its next successful run.',
        'overdue' => 'Check that the scheduler is started regularly on the server, and search the error log for messages about this process.',
        'unknown' => 'No run was recorded since this view exists. A state appears after the next due time.',
        'failed_jobs' => 'Review the failed jobs in the job dashboard, fix the cause and retry them there.',
        'disk_full' => 'A storage target is nearly full. Clean up old ZIP files and deleted videos or extend the storage.',
    ],
    'queue' => [
        'heading' => 'Queue',
        'pending' => 'Waiting jobs',
        'failed' => 'Failed jobs',
    ],
    'disks' => [
        'heading' => 'Storage',
        'usage' => ':percent % used, :free of :total free',
    ],
];
