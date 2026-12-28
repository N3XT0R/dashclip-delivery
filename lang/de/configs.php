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
        'description' => 'Beschreibung',
    ],
    'keys' => [
        PrivacyConfigEntry::STORAGE_PROVIDER_NAME => 'Datenschutz: Name des Speicher-Anbieters (Auftragsverarbeiter), z. B. mit Serverstandort',
        PublicWebsiteConfigEntry::HELP_CENTER_URL => 'Website: Adresse des Hilfe-Centers (leer lassen, um den Link auszublenden)',
        EmailConfigEntry::ADMIN_EMAIL => 'Admin-Mail-Adresse',
        EmailConfigEntry::YOUR_NAME => 'Dein angezeigter Name',
        EmailConfigEntry::GET_BCC_NOTIFICATIONS => 'Channel-Notification Emails als BCC empfangen',
        EmailConfigEntry::REMINDER => 'Erinnerungsmails verschicken',
        EmailConfigEntry::REMINDER_DAYS => 'Anzahl der Tage vor Ablauf für Erinnerungs-E-Mails',
        EmailConfigEntry::FAQ_EMAIL => 'FAQ-Email verschicken wenn auf noreply Nachrichten geantwortet wird?',
        DefaultConfigEntry::EXPIRE_AFTER_DAYS => 'Assignment Gültigkeit in Tagen',
        DefaultConfigEntry::ASSIGN_EXPIRE_COOLDOWN_DAYS => 'Cooldown-Tage je (channel, video)',
        DefaultConfigEntry::INGEST_INBOX_ABSOLUTE_PATH => 'Inbox-Pfad für Videos (absolut)',
        DefaultConfigEntry::POST_EXPIRY_RETENTION_WEEKS => 'Aufbewahrungsfrist gelöschter Videos (in Wochen)',
        DefaultConfigEntry::DISTRIBUTION_ROUNDS => 'Angebotsrunden je Video',
        UploadBatchConfigEntry::MAX_FILES => 'Mehrfach-Upload: Videos auf einmal',
        UploadBatchConfigEntry::MAX_MEGABYTES => 'Mehrfach-Upload: Gesamtgröße in MB',
        UploadHintConfigEntry::MIN_SECONDS => 'Upload-Hinweis: Länge in Sekunden, unter der ein Ausschnitt als sehr kurz gilt (0 = aus)',
        UploadHintConfigEntry::MAX_SECONDS => 'Upload-Hinweis: Länge in Sekunden, ab der ein Ausschnitt empfohlen wird (0 = aus)',
        UploadHintConfigEntry::MIN_RESOLUTION => 'Upload-Hinweis: empfohlene Mindestauflösung in Zeilen, z. B. 720 (0 = aus)',
        FFMPEGConfigEntry::BINARY => 'Pfad zur FFmpeg-Binärdatei (z.B. /usr/bin/ffmpeg)',
        FFMPEGConfigEntry::VIDEO_CODEC => 'Video-Codec für Previews (z.B. libx264)',
        FFMPEGConfigEntry::AUDIO_CODEC => 'Audio-Codec für Previews (z.B. aac)',
        FFMPEGConfigEntry::PRESET => 'FFmpeg-Preset für Geschwindigkeit/Qualität (z.B. medium)',
        FFMPEGConfigEntry::CRF => 'CRF-Qualitätswert 0–51 (z.B. 23)',
        FFMPEGConfigEntry::VIDEO_ARGS => 'Zusätzliche FFmpeg-Optionen (z.B. -movflags +faststart)',
        DefaultConfigEntry::DEFAULT_FILE_SYSTEM => 'Standard-Disk für Videospeicherung',
    ],
];
