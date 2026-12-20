<?php

declare(strict_types=1);

return [
    'video_version_switched' => [
        'subject' => 'Neue Fassung von :video',
        'headline' => 'Der Einsender hat die Fassung gewechselt',
        'greeting' => 'Hallo :channel,',
        'body' => 'Für das Video :video wird ab jetzt die :version ausgeliefert. '
            . 'Die Datei, die du bereits heruntergeladen hast, entspricht nicht mehr dem, was der Einsender'
                .' weitergeben möchte.',
        'what_to_do' => 'Bitte lade das Video erneut herunter, wenn du es noch verwenden willst, und verwende'
            .' die alte Datei nicht weiter.',
        'button' => 'Zu meinen Angeboten',
        'signature' => 'Viele Grüße, dein :app_name Team',
    ],
    'common' => [
        'expires_at' => 'Dieser Link ist bis zum :date gültig.',
        'unknown_user' => 'Unbekannter Nutzer',
        'channel' => 'Kanal:',
    ],
    'channel_access_request' => [
        'subject' => 'Zugriff auf Kanal freigeben',

        'headline' => 'Zugriffsanfrage für einen Kanal',

        'greeting' => 'Hallo :name,',

        'intro' =>
            'für den folgenden Kanal wurde eine Zugriffsanfrage gestellt:',
        'requested_by' => 'Zugriffsanfrage gestellt von:',

        'instruction' =>
            'Wenn du den Zugriff freigeben möchtest, bestätige dies bitte über den folgenden Button.',

        'approve' => 'Zugriff freigeben',

        'outro' =>
            'Nach der Bestätigung erhält die angefragte Person Zugriff gemäß den erteilten Berechtigungen.',

        'revoke_hint' =>
            'Der Zugriff kann später jederzeit durch berechtigte Personen widerrufen werden.',

        'signature' => 'Viele Grüße<br>Dein :app-Team',
        'note_label' => 'Nachricht des Antragstellers:',
    ],
    'channel_access_approved' => [
        'subject' => 'Zugriff auf Kanal freigegeben',

        'headline' => 'Zugriff freigegeben',

        'greeting' => 'Hallo :name,',

        'intro' =>
            'deine Anfrage für den folgenden Kanal wurde genehmigt:',

        'access_notice' =>
            'Du kannst den Kanal ab sofort gemäß den erteilten Berechtigungen nutzen.',

        'signature' => 'Viele Grüße<br>Dein :app-Team',
    ],
    'channel_welcome_email' => [
        'subject' => 'Willkommen beim wöchentlichen Video-Versand',
        'headline' => 'Bitte bestätige den wöchentlichen Video-Versand',
        'greeting' => 'Hi :name,',
        'channel_registered' => 'Dein Kanal wurde in <strong>:app_name</strong> eingetragen, damit du'
            .' regelmäßig neue Videos direkt zur Veröffentlichung bekommst. Bevor'
            .' der Versand startet, musst du nur kurz deine Teilnahme bestätigen.',
        'weekly_opt_in' => 'Wenn du mit dem wöchentlichen Versand einverstanden bist, klick einfach hier:',
        'approve' => 'Teilnahme bestätigen',
        'after_confirmation' => 'Nach der Bestätigung bekommst du automatisch die neuen Videos im gewohnten'
            .' Rhythmus. Wenn du das irgendwann nicht mehr möchtest, reicht eine'
            .' kurze Mail an <a href="mailto::email">:email</a>.',
        'signature' => 'Viele Grüße<br>Dein :app_name-Team',
    ],
    'channel_reception_paused' => [
        'subject'        => 'Video-Empfang pausiert – :channel',
        'headline'       => 'Dein Video-Empfang wurde pausiert',
        'greeting'       => 'Hallo,',
        'body'           => 'Der wöchentliche Video-Empfang für den Kanal <strong>:channel</strong> wurde'
            .' durch einen Administrator pausiert. Wenn du das nicht möchtest,'
            .' kannst du den Empfang über den folgenden Button wieder aktivieren.',
        'reactivate_cta' => 'Empfang reaktivieren',
        'signature'      => 'Viele Grüße<br>Dein :app-Team',
    ],
    'user_inactivity_reminder' => [
        'subject' => 'Du warst länger nicht mehr da',
        'headline' => 'Wir haben dich vermisst',
        'body_without_login' => 'wir haben seit einiger Zeit keine Anmeldung von dir bei :app erfasst. Schau'
            .' doch mal wieder vorbei!',
        'greeting' => 'Hallo :name,',
        'body' => 'du hast dich seit dem :date nicht mehr bei :app eingeloggt. Schau doch mal wieder vorbei!',
        'cta' => 'Jetzt einloggen',
        'opt_out_hint' => 'Diese Erinnerung kannst du jederzeit in deinem Profil unter "Benachrichtigungen per'
            .' E-Mail" abstellen.',
        'signature' => 'Viele Grüße<br>Dein :app-Team',
    ],
    'offer_download_ready' => [
        'subject' => 'Dein Download ist bereit',
        'headline' => 'Dein Download ist bereit',
        'greeting' => 'Hallo :name,',
        'ready' => '{1} ein Video aus „:channel“ liegt als ZIP für dich bereit.|[2,*] :count Videos aus'
            .' „:channel“ liegen als ZIP für dich bereit.',
        'ready_without_channel' => '{1} ein Video liegt als ZIP für dich bereit.|[2,*] :count Videos liegen'
            .' als ZIP für dich bereit.',
        'skipped' => '{1} Ein Video konnte nicht eingepackt werden und fehlt im ZIP.|[2,*] :count Videos'
            .' konnten nicht eingepackt werden und fehlen im ZIP.',
        'button' => 'ZIP herunterladen',
        'validity' => 'Der Download liegt einen Tag für dich bereit. Danach kannst du ihn unter „Meine'
            .' Angebote“ einfach neu vorbereiten.',
        'opt_out_hint' => 'Diese Mail kannst du jederzeit in deinem Profil unter „Benachrichtigungen per'
            .' E-Mail“ abstellen.',
        'signature' => 'Viele Grüße<br>Dein :app-Team',
    ],
    'webdav_upload_rejected' => [
        'subject' => 'Dein Upload :archive wurde nicht übernommen',
        'headline' => 'Upload nicht übernommen',
        'greeting' => 'Hallo :name,',
        'intro' => 'dein ZIP-Archiv „:archive“ wurde nicht übernommen, weil die CSV-Datei darin Fehler'
            .' enthält. Es wurden keine Videos daraus angelegt.',
        'problems' => 'Folgendes ist uns aufgefallen:',
        'retry' => 'Korrigiere bitte die CSV-Datei, packe das ZIP-Archiv neu und lade es noch einmal hoch.',
        'button' => 'Beispiel-CSV herunterladen',
        'signature' => 'Viele Grüße<br>Dein :app-Team',
        'notification_title' => 'Upload nicht übernommen',
        'notification_body' => 'Die CSV-Datei in **:archive** enthält :count Fehler. Die Details haben wir dir'
            .' per E-Mail geschickt.',
    ],
];
