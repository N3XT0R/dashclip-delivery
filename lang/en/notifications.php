<?php

declare(strict_types=1);

use App\Notifications\ChannelAccessApprovedNotification;
use App\Notifications\OfferDownloadReadyNotification;
use App\Notifications\OffersExpiringNotification;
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
            OffersExpiringNotification::class => 'Remind me before offers for my channel end',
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
    'offers_expiring' => [
        'title' => 'Offers end soon',
        'body' => '{1} One offer for ":channel" ends within the next :hours hours.|[2,*] :count offers for ":channel" end within the next :hours hours.',
        'watchlist' => 'On the watchlist:',
        'action' => 'View offers',
    ],
    'video_downloaded' => [
        'title' => '{1} Your video was downloaded|[2,*] :count downloads of your videos',
        'line' => ':title – :channel',
        'more' => '{1} and one more download|[2,*] and :count more downloads',
        'action' => '{1} Open video history|[2,*] View downloads',
    ],
];
