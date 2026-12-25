<?php

declare(strict_types=1);

return [
    'fields' => [
        'name' => 'Teamname',
        'display_name' => 'Gemeinsamer Einsendername',
        'display_name_helper' => 'Optional, zum Beispiel "Familie Müller". Kanäle sehen diesen Namen bei Videos, die ein beliebiges Mitglied des Teams hochlädt.',
        'use_shared_name' => 'Gemeinsamen Namen für alle Mitglieder verwenden',
        'use_shared_name_helper' => 'Ausgeschaltet sehen Kanäle den eigenen Einsendernamen des jeweiligen Mitglieds.',
    ],
    'register' => [
        'label' => 'Team anlegen',
    ],
    'members' => [
        'navigation_label' => 'Teammitglieder',
        'title' => 'Teammitglieder',
        'invitations_heading' => 'Offene Einladungen',
        'no_invitations' => 'Keine offenen Einladungen.',
        'invitation_expires' => 'gültig bis :date',
        'columns' => [
            'name' => 'Name',
            'email' => 'E-Mail',
            'role' => 'Rolle',
        ],
        'roles' => [
            'owner' => 'Inhaber',
            'member' => 'Mitglied',
        ],
    ],
    'actions' => [
        'invite' => 'Mitglied einladen',
        'leave' => 'Team verlassen',
        'remove' => 'Entfernen',
        'revoke' => 'Zurückziehen',
        'delete' => 'Team löschen',
        'delete_description' => 'Nur Teams ohne Videos können gelöscht werden. Dein persönliches Team bleibt bestehen.',
    ],
    'notifications' => [
        'invited' => 'Einladung an :email gesendet',
        'joined' => 'Du bist dem Team :team beigetreten',
        'left' => 'Du hast das Team :team verlassen',
        'removed' => ':name wurde aus dem Team entfernt',
        'deleted' => 'Team gelöscht',
    ],
    'errors' => [
        'owner_only' => 'Das kann nur der Inhaber des Teams.',
        'owner_stays' => 'Der Inhaber kann das Team weder verlassen noch daraus entfernt werden.',
        'already_member' => 'Diese Adresse gehört bereits zu einem Teammitglied.',
        'invitation_invalid' => 'Diese Einladung ist nicht mehr gültig. Bitte den Inhaber des Teams um eine neue.',
        'invitation_other_account' => 'Diese Einladung ging an eine andere E-Mail-Adresse. Melde dich mit dieser Adresse an, um sie anzunehmen.',
        'personal_team' => 'Dein persönliches Team kann nicht gelöscht werden.',
        'has_videos' => 'Das Team hat noch Videos und kann nicht gelöscht werden.',
    ],
    'mail' => [
        'subject' => 'Einladung in das Team :team',
        'heading' => 'Tritt :team bei',
        'intro_by' => ':name lädt dich in das Team :team ein.',
        'intro' => 'Du bist in das Team :team eingeladen.',
        'explanation' => 'Teammitglieder teilen ihre Videos und reichen unter dem Namen des Teams ein, jede Person mit eigener Anmeldung. Wenn du noch kein Konto hast, registriere dich zuerst mit dieser E-Mail-Adresse.',
        'button' => 'Einladung annehmen',
        'expires' => 'Die Einladung ist bis :date gültig.',
        'signature' => 'Viele Grüße, dein :app-Team',
    ],
];
