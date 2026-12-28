<?php

declare(strict_types=1);

use App\Notifications\ChannelAccessApprovedNotification;
use App\Notifications\OfferDownloadReadyNotification;
use App\Notifications\UsageReferenceSharedNotification;
use App\Notifications\UserInactivityReminderNotification;
use App\Notifications\UserUploadDuplicatedNotification;
use App\Notifications\UserUploadProceedNotification;
use App\Notifications\VideoDownloadedNotification;

return [
    'preferences' => [
        'title' => 'Notifications',
        'description' => 'Choose per event how you are notified. Changes apply from the next notification on.',
        'required' => 'Required notice about your account, cannot be switched off.',
    ],
    'channels' => [
        'mail' => 'Email',
        'database' => 'In the portal',
    ],
    'mail' => [
        'types' => [
            UserUploadDuplicatedNotification::class => 'Notify on duplicated entries',
            UserUploadProceedNotification::class => 'Notify when user upload is processed',
            ChannelAccessApprovedNotification::class => 'Notify when channel access is approved',
            UserInactivityReminderNotification::class => 'Remind me when I haven\'t logged in for a while',
            OfferDownloadReadyNotification::class => 'Email me the download link once it is ready',
            UsageReferenceSharedNotification::class => 'Notify me when a channel shows where it used my video',
            VideoDownloadedNotification::class => 'Notify me when a channel downloads my video',
        ],
    ],
    'channel_access_approved' => [
        'title' => 'Channel Access Approved',
        'body' => 'Your access to the channel ":channelName" has been approved.',
    ],
    'user_upload_duplicated' => [
        'body' => 'The file ":filename" was detected as a duplicate and was deleted.',
    ],
    'user_upload_proceed' => [
        'body' => 'Your file ":filename" has been successfully processed.',
    ],
    'usage_shared' => [
        'title' => 'Your video was used',
        'body' => '":channel" used ":title".',
        'action' => 'Open video history',
    ],
    'video_downloaded' => [
        'title' => '{1} Your video was downloaded|[2,*] :count downloads of your videos',
        'line' => ':title – :channel',
        'more' => '{1} and one more download|[2,*] and :count more downloads',
        'action' => '{1} Open video history|[2,*] View downloads',
    ],
];
