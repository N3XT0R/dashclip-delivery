<?php

declare(strict_types=1);

use App\Constants\Config\DefaultConfigEntry;
use App\Constants\Config\EmailConfigEntry;
use App\Constants\Config\FFMPEGConfigEntry;
use App\Constants\Config\PrivacyConfigEntry;
use App\Constants\Config\PublicWebsiteConfigEntry;
use App\Constants\Config\UploadBatchConfigEntry;
use App\Constants\Config\UploadHintConfigEntry;

return [
    'labels' => [
        'description' => 'Description',
    ],
    'keys' => [
        PrivacyConfigEntry::STORAGE_PROVIDER_NAME => 'Privacy: name of the storage provider (processor), e.g. with server location',
        PublicWebsiteConfigEntry::HELP_CENTER_URL => 'Website: address of the help center (leave empty to hide the link)',
        EmailConfigEntry::ADMIN_EMAIL => 'Admin email address',
        EmailConfigEntry::YOUR_NAME => 'Your display name',
        EmailConfigEntry::GET_BCC_NOTIFICATIONS => 'Receive channel notification emails as BCC',
        EmailConfigEntry::REMINDER => 'Send reminder emails',
        EmailConfigEntry::REMINDER_DAYS => 'Number of days before expiration for reminder emails',
        EmailConfigEntry::FAQ_EMAIL => 'Send FAQ email when replying to noreply messages?',
        DefaultConfigEntry::EXPIRE_AFTER_DAYS => 'Assignment validity in days',
        DefaultConfigEntry::ASSIGN_EXPIRE_COOLDOWN_DAYS => 'Cooldown days per (channel, video)',
        DefaultConfigEntry::INGEST_INBOX_ABSOLUTE_PATH => 'Inbox path for videos (absolute)',
        DefaultConfigEntry::POST_EXPIRY_RETENTION_WEEKS => 'Retention period of deleted videos (in weeks)',
        DefaultConfigEntry::DISTRIBUTION_ROUNDS => 'Offer rounds per video',
        UploadBatchConfigEntry::MAX_FILES => 'Multiple upload: videos at once',
        UploadBatchConfigEntry::MAX_MEGABYTES => 'Multiple upload: total size in MB',
        UploadHintConfigEntry::MIN_SECONDS => 'Upload hint: length in seconds below which a section counts as very short (0 = off)',
        UploadHintConfigEntry::MAX_SECONDS => 'Upload hint: length in seconds from which a section is recommended (0 = off)',
        UploadHintConfigEntry::MIN_RESOLUTION => 'Upload hint: recommended minimum resolution in lines, e.g. 720 (0 = off)',
        FFMPEGConfigEntry::BINARY => 'Path to FFmpeg binary (e.g. /usr/bin/ffmpeg)',
        FFMPEGConfigEntry::VIDEO_CODEC => 'Video codec for previews (e.g. libx264)',
        FFMPEGConfigEntry::AUDIO_CODEC => 'Audio codec for previews (e.g. aac)',
        FFMPEGConfigEntry::PRESET => 'FFmpeg preset for speed/quality (e.g. medium)',
        FFMPEGConfigEntry::CRF => 'CRF quality value 0–51 (e.g. 23)',
        FFMPEGConfigEntry::VIDEO_ARGS => 'Additional FFmpeg options (e.g. -movflags +faststart)',
        DefaultConfigEntry::DEFAULT_FILE_SYSTEM => 'Default disk for video storage',
    ],
];
