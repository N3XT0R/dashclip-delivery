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
            OffersExpiringNotification::class => 'Erinnern, bevor Angebote meines Kanals ablaufen',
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
    'offers_expiring' => [
        'title' => 'Angebote laufen bald ab',
        'body' => '{1} Ein Angebot für „:channel“ läuft in den nächsten :hours Stunden ab.|[2,*] :count Angebote für „:channel“ laufen in den nächsten :hours Stunden ab.',
        'watchlist' => 'Auf der Merkliste:',
        'action' => 'Angebote ansehen',
    ],
    'video_downloaded' => [
        'title' => '{1} Dein Video wurde heruntergeladen|[2,*] :count Downloads deiner Videos',
        'line' => ':title – :channel',
        'more' => '{1} und ein weiterer Download|[2,*] und :count weitere Downloads',
        'action' => '{1} Videoverlauf öffnen|[2,*] Downloads ansehen',
    ],
];
