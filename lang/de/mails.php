<?php

declare(strict_types=1);

return [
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
        'channel_registered' => 'Dein Kanal wurde in <strong>:app_name</strong> eingetragen, damit du regelmäßig neue Videos direkt zur Veröffentlichung bekommst. Bevor der Versand startet, musst du nur kurz deine Teilnahme bestätigen.',
        'weekly_opt_in' => 'Wenn du mit dem wöchentlichen Versand einverstanden bist, klick einfach hier:',
        'approve' => 'Teilnahme bestätigen',
        'after_confirmation' => 'Nach der Bestätigung bekommst du automatisch die neuen Videos im gewohnten Rhythmus. Wenn du das irgendwann nicht mehr möchtest, reicht eine kurze Mail an <a href="mailto::email">:email</a>.',
        'signature' => 'Viele Grüße<br>Dein :app_name-Team',
    ],
    'channel_reception_paused' => [
        'subject'        => 'Video-Empfang pausiert – :channel',
        'headline'       => 'Dein Video-Empfang wurde pausiert',
        'greeting'       => 'Hallo,',
        'body'           => 'Der wöchentliche Video-Empfang für den Kanal <strong>:channel</strong> wurde durch einen Administrator pausiert. Wenn du das nicht möchtest, kannst du den Empfang über den folgenden Button wieder aktivieren.',
        'reactivate_cta' => 'Empfang reaktivieren',
        'signature'      => 'Viele Grüße<br>Dein :app-Team',
    ],
    'user_inactivity_reminder' => [
        'subject' => 'Du warst länger nicht mehr da',
        'headline' => 'Wir haben dich vermisst',
        'body_without_login' => 'wir haben seit einiger Zeit keine Anmeldung von dir bei :app erfasst. Schau doch mal wieder vorbei!',
        'greeting' => 'Hallo :name,',
        'body' => 'du hast dich seit dem :date nicht mehr bei :app eingeloggt. Schau doch mal wieder vorbei!',
        'cta' => 'Jetzt einloggen',
        'opt_out_hint' => 'Diese Erinnerung kannst du jederzeit in deinem Profil unter "Benachrichtigungen per E-Mail" abstellen.',
        'signature' => 'Viele Grüße<br>Dein :app-Team',
    ],
    'offer_download_ready' => [
        'subject' => 'Dein Download ist bereit',
        'headline' => 'Dein Download ist bereit',
        'greeting' => 'Hallo :name,',
        'ready' => '{1} ein Video aus „:channel“ liegt als ZIP für dich bereit.|[2,*] :count Videos aus „:channel“ liegen als ZIP für dich bereit.',
        'ready_without_channel' => '{1} ein Video liegt als ZIP für dich bereit.|[2,*] :count Videos liegen als ZIP für dich bereit.',
        'skipped' => '{1} Ein Video konnte nicht eingepackt werden und fehlt im ZIP.|[2,*] :count Videos konnten nicht eingepackt werden und fehlen im ZIP.',
        'button' => 'ZIP herunterladen',
        'validity' => 'Der Download liegt einen Tag für dich bereit. Danach kannst du ihn unter „Meine Angebote“ einfach neu vorbereiten.',
        'opt_out_hint' => 'Diese Mail kannst du jederzeit in deinem Profil unter „Benachrichtigungen per E-Mail“ abstellen.',
        'signature' => 'Viele Grüße<br>Dein :app-Team',
    ],
    'webdav_upload_rejected' => [
        'subject' => 'Dein Upload :archive wurde nicht übernommen',
        'headline' => 'Upload nicht übernommen',
        'greeting' => 'Hallo :name,',
        'intro' => 'dein ZIP-Archiv „:archive“ wurde nicht übernommen, weil die CSV-Datei darin Fehler enthält. Es wurden keine Videos daraus angelegt.',
        'problems' => 'Folgendes ist uns aufgefallen:',
        'retry' => 'Korrigiere bitte die CSV-Datei, packe das ZIP-Archiv neu und lade es noch einmal hoch.',
        'button' => 'Beispiel-CSV herunterladen',
        'signature' => 'Viele Grüße<br>Dein :app-Team',
        'notification_title' => 'Upload nicht übernommen',
        'notification_body' => 'Die CSV-Datei in **:archive** enthält :count Fehler. Die Details haben wir dir per E-Mail geschickt.',
    ],
    'weekly_distribution_report' => [
        'subject' => 'Wochenbericht Verteilung :week: :status',
        'headline' => 'Wochenbericht der Verteilung, :week',
        'greeting' => 'Hallo :name,',
        'period' => 'Zeitraum: :from bis :until.',
        'no_data' => 'keine Daten',
        'status' => [
            'success' => 'Erfolgreich',
            'empty' => 'Leerer Lauf',
            'partial' => 'Teilerfolg',
            'failed' => 'Fehlgeschlagen',
        ],
        'status_hint' => [
            'success' => 'Alle Schritte sind gelaufen und es wurden neue Angebote erstellt.',
            'empty' => 'Alle Schritte sind gelaufen, es gab aber nichts zu verteilen.',
            'partial' => 'Die Verteilung ist für einige Einsender fehlgeschlagen, die übrigen Angebote wurden erstellt.',
            'failed' => 'Der Lauf wurde beim Schritt :step abgebrochen. Folgeschritte sind nicht gelaufen.',
        ],
        'figures' => [
            'offers' => 'Zuteilungen',
            'backlog' => 'Rückstand',
            'downloads' => 'Heruntergeladene Angebote',
            'returns' => 'Rückgaben',
            'failed_videos' => 'Fehlgeschlagene Verarbeitungen',
        ],
        'counting' => [
            'offers' => 'Angebote, die dieser Lauf erstellt hat. "keine Daten", wenn die Verteilung nicht gestartet ist.',
            'backlog' => 'Fertig verarbeitete Videos, die noch kein Angebot bekommen haben, am Ende des Laufs.',
            'downloads' => 'Angebote mit mindestens einem Download im Zeitraum, jedes Angebot einmal.',
            'returns' => 'Angebote, die ein Kanal im Zeitraum zurückgegeben hat.',
            'failed_videos' => 'Videos, deren Verarbeitung im Zeitraum fehlgeschlagen ist und noch fehlschlägt.',
        ],
        'signature' => 'Viele Grüße<br>Dein :app-System',
    ],
    'offers_expiring' => [
        'subject' => '{1} Ein Angebot läuft bald ab|[2,*] :count Angebote laufen bald ab',
        'headline' => 'Angebote laufen bald ab',
        'greeting' => 'Hallo :name,',
        'intro' => '{1} ein Angebot für „:channel“ läuft in den nächsten :hours Stunden ab. Danach kann es an einen anderen Kanal gehen.|[2,*] :count Angebote für „:channel“ laufen in den nächsten :hours Stunden ab. Danach können sie an andere Kanäle gehen.',
        'watchlist' => 'Davon stehen auf deiner Merkliste:',
        'button' => 'Angebote ansehen',
        'opt_out_hint' => 'Diese Erinnerung kannst du jederzeit in deinem Profil unter „Benachrichtigungen“ abstellen.',
        'signature' => 'Viele Grüße<br>Dein :app-Team',
    ],
    'video_downloaded' => [
        'subject' => '{1} Dein Video wurde heruntergeladen|[2,*] :count Downloads deiner Videos',
        'greeting' => 'Hallo :name,',
        'intro' => '{1} gute Nachrichten: Ein Kanal hat dein Video heruntergeladen.|[2,*] gute Nachrichten: Kanäle haben deine Videos heruntergeladen.',
        'button' => 'Alle Downloads ansehen',
        'opt_out_hint' => 'Diese Mail kannst du jederzeit in deinem Profil unter „Benachrichtigungen“ abstellen.',
        'signature' => 'Viele Grüße<br>Dein :app-Team',
    ],
];
