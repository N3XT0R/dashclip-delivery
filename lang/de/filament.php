<?php

declare(strict_types=1);

return [
    'general' => [
        'actions' => [
            'upload' => 'Video hochladen',
        ],
    ],
    'channel_application' => [
        'title' => 'Zugang zu Kanalvideos beantragen',
        'navigation_label' => 'Zugang beantragen',
        'navigation_group' => __('nav.channel_owner'),
        'table' => [
            'record_title' => 'Historie der Kanalzugangs-Anfragen',
            'columns' => [
                'channel' => 'Kanal',
                'status' => 'Status',
                'reject_reason' => 'Ablehnungsgrund',
                'submitted_at' => 'Eingereicht am',
                'updated_at' => 'Aktualisiert am',
                'channel_unknown' => 'Neuer Kanal',
            ],
            'actions' => [
                'view' => [
                    'label' => 'Details anzeigen',
                    'modal_heading' => 'Details zur Kanalzugangs-Anfrage',
                ],
            ],
        ],
        'form' => [
            'about_title' => 'Vorteile der freiwilligen Registrierung',
            'about_intro' => 'Mit einer kostenlosen Registrierung als Kanalbetreiber erhältst du zusätzliche'
                .' Sicherheit und Kontrolle für deine Kanalangebote – ohne dass sich am'
                .' bisherigen Ablauf etwas ändert.',
            'about_benefit_security_title' => 'Mehr Sicherheit',
            'about_benefit_security' => 'Nur registrierte und eingeloggte Kanalbetreiber können exklusive'
                .' Angebotslinks nutzen. So sind deine Inhalte noch besser vor fremden'
                .' Zugriffen geschützt.',
            'about_benefit_control_title' => 'Volle Kontrolle',
            'about_benefit_control' => 'Dein Benutzerkonto ist direkt mit deinem Kanal verknüpft. Du kannst'
                .' alle Angebote einfach und sicher verwalten.',
            'about_benefit_portal_title' => 'Alles auf einen Blick',
            'about_benefit_portal' => 'Alle dir zugeteilten Videos findest du nicht nur in deinen'
                .' E-Mail-Angeboten, sondern auch jederzeit übersichtlich in deinem'
                .' persönlichen Portal. Dort kannst du alle Clips verwalten,'
                .' herunterladen oder den aktuellen Status einsehen.',
            'about_benefit_remain_title' => 'Freiwillig & Flexibel',
            'about_benefit_remain' => 'Die Registrierung ist freiwillig und deine bisherigen Zugriffswege per'
                .' E-Mail-Link bleiben weiterhin vollständig verfügbar.',
            'about_footer' => 'Die Freischaltung erfolgt nach kurzer Prüfung. Anschließend hast du Zugriff auf'
                .' alle aktuellen und zukünftigen Angebote in deinem Kanal.',
            'request_other_channel' => 'Mein Kanal ist nicht in der Liste',
            'channel_label' => 'Vorhandenen Kanal auswählen',
            'new_channel_section_label' => 'Angaben für neuen Kanal',
            'new_channel_name_label' => 'Kanalname',
            'new_channel_name_placeholder' => 'Vollständigen Namen des gewünschten Kanals eingeben',
            'new_channel_creator_name_label' => 'Name des Betreibers',
            'new_channel_creator_name_placeholder' => 'Name der verantwortlichen Person oder Organisation',
            'new_channel_email_label' => 'Kontakt-E-Mail',
            'new_channel_email_placeholder' => 'E-Mail-Adresse für den Kanal eintragen',
            'new_channel_youtube_name_label' => 'YouTube-Kanal (optional)',
            'new_channel_youtube_name_placeholder' => 'YouTube-Kanal-Name (optional)',
            'note_label' => 'Begründung',
            'reject_reason_label' => 'Ablehnungsgrund',
            'note_placeholder' => 'Geben Sie hier einen kurzen Grund an, warum Sie Zugang zu den Videos dieses'
                .' Kanals benötigen.',
            'submit' => 'Bewerbung absenden',
            'status_title' => 'Antrag bereits gestellt für :channel',
            'status_message' => 'Du hast bereits eine Bewerbung für diesen Kanal gestellt. Status: :status',
            'status_note' => 'Bitte warte, bis die Bewerbung bearbeitet wurde. Wir kontaktieren dich sobald'
                .' wie möglich.',
            'submitted_at' => 'Eingereicht am:',
            'choose_channel' => 'Kanal auswählen',
        ],
        'status' => [
            'pending' => 'In Bearbeitung',
            'approved' => 'Genehmigt',
            'rejected' => 'Abgelehnt',
        ],
        'messages' => [
            'success' => [
                'application_submitted' => 'Anfrage eingereicht!',
            ],
            'error' => [
                'already_applied' => 'Du hast für diesen Kanal bereits eine Anfrage eingereicht.',
                'no_channels' => 'Es sind keine Kanäle für eine Anfrage verfügbar.',
            ],
        ],
    ],
    'admin_channel_application' => [
        'navigation_label' => 'Kanalzugangs-Anfragen',
        'navigation_group' => __('nav.channels'),
        'table' => [
            'columns' => [
                'applicant' => 'Bewerber',
                'user_email' => 'Benutzer-E-Mail',
                'channel' => 'Kanal',
                'status' => 'Status',
                'submitted_at' => 'Eingereicht am',
                'updated_at' => 'Aktualisiert am',
            ],
        ],
        'form' => [
            'fields' => [
                'user_email' => 'Benutzer-E-Mail',
                'note' => 'Notiz',
                'reason' => 'Begründung',
                'new_channel' => 'Neuer Kanal',
                'new_channel_name_label' => 'Kanalname',
                'new_channel_creator_name_label' => 'Name des Betreibers',
                'new_channel_email_label' => 'Kontakt-E-Mail',
                'new_channel_youtube_name_label' => 'YouTube-Kanal (optional)',
            ],
            'sections' => [
                'existing_channel' => 'Vorhandener Kanal',
                'new_channel' => 'Neuer Kanal',
            ],
        ],
        'status' => [
            'pending' => 'In Bearbeitung',
            'approved' => 'Genehmigt',
            'rejected' => 'Abgelehnt',
        ],
    ],
    'relation_manager' => [
        'channels' => [
            'title' => 'Zugewiesene Kanäle',
        ]
    ],
    'user_revoke_channel_access' => [
        'label' => 'Kanalzugriff entziehen',
        'success_notification_title' => 'Kanalzugriff wurde entzogen',
    ],
    'video_resource' => [
        'model_label' => 'Video',
        'plural_model_label' => 'Videos',
        'view' => [
            'fields' => [
                'video_preview' => 'Vorschau',
                'original_name' => 'Video-Titel',
                'original_name_description' => 'Meine hochgeladenen Clips',
                'bundle_key' => 'Bundle',
                'preferred_channel' => 'Wunschkanal',
                'blurred' => 'Kennzeichen',
                'blurred_state' => 'Unkenntlich gemacht, das Original bleibt erhalten. Automatische Erkennung'
                    .' bietet keine Garantie.',
                'created_at' => 'Upload am',
                'available_assignments_count' => 'Verfügbare Angebote',
                'expired_assignments_count' => 'Abgelaufene Angebote',
                'status' => 'Angebotsstatus',
                'duration' => 'Dauer',
                'duration_tooltip' => 'Gesamtlänge des Videos',
                'note' => 'Kommentar vom Kanalbetreiber',
                'processing_status' => 'Verarbeitungsstatus',
                'preview' => 'Vorschau',
                'view_type' => 'Ansichtstyp',
                'view_details' => 'Details anzeigen',
            ],
            'messages' => [
                'no_videos' => 'Es sind keine Videos verfügbar.',
                'table_description' => 'Hier siehst du alle Videos, die du selbst für andere Kanäle hochgeladen hast.',
                'version_switched' => 'Ab jetzt wird die :version ausgeliefert.',
                'version_not_switchable' => 'Für dieses Video gibt es keine zweite Fassung mehr.',
                'not_deletable' => 'Das Video kann nicht mehr gelöscht werden, weil es inzwischen einem Kanal'
                    .' angeboten wurde.',
            ],
        ],
    ],
    'video_upload' => [
        'navigation_label' => 'Video Upload',
        'navigation_group' => __('nav.media'),
        'subheading' => 'Lade hier deine Videos hoch. Wir benachrichtigen dich, sobald die Verarbeitung'
            .' abgeschlossen ist.',
        'title' => 'Video hochladen',
        'form' => [
            'fields' => [
                'file' => 'Videodatei',
                'duration' => 'Dauer (Sekunden)',
                'start_sec' => 'Startzeit (mm:ss)',
                'end_sec' => 'Endzeit (mm:ss)',
                'upload_hint' => 'Upload-Hinweis',
                'upload_hint_state' => 'Die Zeitfelder werden automatisch freigeschaltet, sobald ein Video'
                    .' hochgeladen wurde.',
                'note' => 'Notiz',
                'bundle_key' => 'Bundle ID',
                'bundle_key_helper_text' => 'Optional: Verwende dieselbe Bundle-ID für Videos, die'
                    .' zusammengehören. Sie werden gemeinsam an denselben Kanal gesendet,'
                    .' damit z. B. mehrere Perspektiven oder Teile einer zusammenhängenden'
                    .' Story kombiniert werden können.',
                'role' => 'Rolle',
                'role_helper_text' => 'Optional: Gibt die Kameraposition oder Perspektive des Videos an, z. B.'
                    .' Front (F) oder Rear (R)',
                'preferred_channel' => 'Wunschkanal',
                'preferred_channel_helper_text' => 'Optional: Wähle den Kanal, dem wir dein Video zuerst'
                    .' anbieten sollen. Klappt das nicht, weil der Kanal gerade keine'
                    .' Videos annimmt oder sein Wochenlimit erreicht hat, läuft die normale'
                    .' Verteilung.',
                'censor_hint' => 'Erkannte Kennzeichen werden vor der Weitergabe automatisch unkenntlich gemacht. '
                    . 'Das Original bleibt erhalten. Wer das Team besitzt, kann das im Profil unter '
                    . '„Einstellungen“ abschalten.',
            ],
            'messages' => [
                'success' => [
                    'process_started' => 'Die Verarbeitung kann je nach Video-Größe einige Minuten dauern. Du'
                        .' erhältst eine Benachrichtigung, sobald der Upload abgeschlossen ist.',
                ],
            ],
            'components' => [

            ],
        ],
    ],
    'admin' => [
        'navigation' => [
            'content' => 'Inhalte',
            'media' => 'Medien',
            'settings' => 'Einstellungen',
            'system' => 'System',
        ],
        'labels' => [
            'applicant_name' => 'Einsender-Name',
            'assignment' => 'Zuweisung',
            'assignment_id' => 'Zuweisungs-ID',
            'assignments' => 'Zuweisungen',
            'offer_round' => 'Runde',
            'batch' => 'Batch',
            'batches' => 'Batches',
            'bounced' => 'Bounced',
            'bounced_at' => 'Bounce am',
            'cast_type' => 'Cast-Typ',
            'channel' => 'Kanal',
            'channels' => 'Kanäle',
            'clicked_at' => 'Geklickt am',
            'clip_id' => 'Clip-ID',
            'clips' => 'Clips',
            'config' => 'Konfiguration',
            'configs' => 'Konfigurationen',
            'content' => 'Inhalt',
            'created' => 'Erstellt',
            'creator' => 'Creator',
            'deleted' => 'gelöscht',
            'direction' => 'Richtung',
            'disk' => 'Disk',
            'download' => 'Download',
            'downloaded_at' => 'Heruntergeladen am',
            'downloads' => 'Downloads',
            'dropbox' => 'Dropbox',
            'dropbox_connect' => 'Dropbox verbinden',
            'email' => 'E-Mail',
            'email_address' => 'E-Mail-Adresse',
            'last_login' => 'Letzte Anmeldung',
            'last_login_reminder' => 'Letzte Inaktivitätserinnerung',
            'no_login_reminder' => 'Noch keine Erinnerung',
            'never_logged_in' => 'Keine Anmeldung erfasst',
            'email_content' => 'E-Mail-Inhalt',
            'end' => 'Ende',
            'end_time' => 'Endzeit',
            'ext' => 'Ext',
            'expired' => 'Abgelaufen',
            'file_name' => 'Dateiname',
            'from' => 'von',
            'headers' => 'Header',
            'locale' => 'Sprache',
            'locale_system_default' => 'Systemstandard',
            'mail_log' => 'Mail Log',
            'meta' => 'Meta',
            'note' => 'Notiz',
            'offer_link_clicks' => 'Offer-Link-Klicks',
            'open' => 'Öffnen',
            'open_offer' => 'Offer öffnen',
            'owner' => 'Owner',
            'page' => 'Seite',
            'pages' => 'Seiten',
            'password' => 'Passwort',
            'pause_video_reception' => 'Videoempfang pausieren',
            'show_on_homepage' => 'Auf der Startseite anzeigen',
            'paused_video_reception' => 'Videoempfang pausiert',
            'blurred' => 'Kennzeichen unkenntlich gemacht',
            'blurred_no' => 'Nein, unbearbeitete Fassung',
            'blurred_yes' => 'Ja, Original wird daneben aufbewahrt',
            'preferred_channel' => 'Wunschkanal',
            'preview' => 'Vorschau',
            'recipient' => 'Empfänger',
            'replied_at' => 'Antwort am',
            'reset_password' => 'Passwort zurücksetzen',
            'roles' => 'Rollen',
            'section' => 'Sektion',
            'sent' => 'Gesendet',
            'sent_at' => 'Gesendet am',
            'show_email_content' => 'E-Mail-Inhalt anzeigen',
            'size' => 'Größe',
            'start' => 'Start',
            'start_time' => 'Startzeit',
            'status' => 'Status',
            'subject' => 'Betreff',
            'submitted_account' => 'Einsender-Account',
            'submitted_by' => 'Einsender',
            'team' => 'Team',
            'teams' => 'Teams',
            'to' => 'bis',
            'user' => 'Benutzer',
            'user_agent' => 'User Agent',
            'value' => 'Wert',
            'verified' => 'Verifiziert',
            'via_preferred_channel' => 'Wunschkanal',
            'video' => 'Video',
            'video_name' => 'Videoname',
            'videos' => 'Videos',
            'weekly_quota' => 'Wochenquote',
        ],
        'messages' => [
            'config_save_failed_title' => 'Speichern fehlgeschlagen',
            'config_save_failed_body' => 'Die Konfiguration konnte nicht gespeichert werden. Bitte prüfen Sie'
                .' Ihre Eingaben.',
            'empty_email_content' => 'Kein Inhalt vorhanden',
            'password_helper' => 'Wenn du nichts angibst, wird ein zufälliges Passwort generiert.',
            'password_reset_to' => 'Passwort zurückgesetzt auf ":password"',
        ],
    ],
    'standard' => [
        'profile' => [
            'label' => 'Profil',
        ],
        'channel_team' => [
            'navigation_label' => 'Kanäle',
            'model_label' => 'Kanal-Zuweisung',
            'plural_model_label' => 'Kanal-Zuweisungen',
            'record_title' => 'Kanäle',
            'fields' => [
                'name' => 'Name',
                'youtube_channel' => 'YouTube-Kanal',
                'quota' => 'Quota (Videos/Woche)',
            ],
        ],
        'video_assignments' => [
            'title' => 'Zuweisungen',
            'columns' => [
                'channel' => 'Kanal',
                'status' => 'Status',
                'valid_until' => 'Gültig bis',
                'download_status' => 'Download-Status',
            ],
            'descriptions' => [
                'channel' => 'Ziel-Kanal für dieses Angebot',
                'expires_at' => 'Offer-Link läuft ab',
            ],
            'filters' => [
                'status' => 'Status filtern',
            ],
            'options' => [
                'queued' => 'Offen',
                'notified' => 'Verfügbar',
                'picked_up' => 'Angenommen',
                'rejected' => 'Zurückgegeben',
                'expired' => 'Abgelaufen',
            ],
            'empty' => [
                'heading' => 'Keine Zuweisungen vorhanden',
                'description' => 'Sobald dieses Video verteilt wird, siehst du hier alle Offers.',
            ],
            'download' => [
                'returned' => 'Zurückgegeben',
                'expired' => 'Abgelaufen',
                'downloaded_at' => 'Heruntergeladen am :date',
                'not_downloaded' => 'Noch nicht heruntergeladen',
            ],
        ],
    ],
];
