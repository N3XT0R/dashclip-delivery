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
        'title' => 'Benachrichtigungen',
        'description' => 'Wähle pro Ereignis, auf welchem Weg du benachrichtigt wirst. Änderungen gelten ab der nächsten Benachrichtigung.',
        'required' => 'Erforderlicher Hinweis zu deinem Konto, kann nicht abbestellt werden.',
    ],
    'channels' => [
        'mail' => 'E-Mail',
        'database' => 'Im Portal',
    ],
    'mail' => [
        'types' => [
            UserUploadDuplicatedNotification::class => 'Benachrichtigen bei doppelten Uploads',
            UserUploadProceedNotification::class => 'Benachrichtigen nach erfolgreicher Verarbeitung',
            ChannelAccessApprovedNotification::class => 'Benachrichtigen wenn der Kanalzugriff genehmigt wurde',
            UserInactivityReminderNotification::class => 'Erinnern, wenn ich länger nicht eingeloggt war',
            OfferDownloadReadyNotification::class => 'Download-Link per E-Mail schicken, sobald er bereit ist',
            UsageReferenceSharedNotification::class => 'Benachrichtigen, wenn ein Kanal zeigt, wo er mein Video verwendet hat',
            VideoDownloadedNotification::class => 'Benachrichtigen, wenn ein Kanal mein Video herunterlädt',
        ],

    ],
    'channel_access_approved' => [
        'title' => 'Kanalzugriff genehmigt',
        'body' => 'Ihr Zugriff auf den Kanal ":channelName" wurde genehmigt.',
    ],
    'user_upload_duplicated' => [
        'body' => 'Die Datei ":filename" wurde als Duplikat erkannt und wurde gelöscht.',
    ],
    'user_upload_proceed' => [
        'body' => 'Ihre Datei ":filename" wurde erfolgreich verarbeitet.',
    ],
    'usage_shared' => [
        'title' => 'Dein Video wurde verwendet',
        'body' => '„:channel“ hat „:title“ verwendet.',
        'action' => 'Videoverlauf öffnen',
    ],
    'video_downloaded' => [
        'title' => '{1} Dein Video wurde heruntergeladen|[2,*] :count Downloads deiner Videos',
        'line' => ':title – :channel',
        'more' => '{1} und ein weiterer Download|[2,*] und :count weitere Downloads',
        'action' => '{1} Videoverlauf öffnen|[2,*] Downloads ansehen',
    ],
];
