<?php

declare(strict_types=1);

return [
    'fields' => [
        'name' => 'Teamname',
        'display_name' => 'Gemeinsamer Einsendername',
        'display_name_helper' => 'Optional, zum Beispiel "Familie Müller". Kanäle sehen diesen Namen bei Videos, die ein beliebiges Mitglied des Teams hochlädt.',
        'use_shared_name' => 'Gemeinsamen Namen für alle Mitglieder verwenden',
        'use_shared_name_helper' => 'Ausgeschaltet sehen Kanäle den eigenen Einsendernamen des jeweiligen Mitglieds.',
        'take_over_videos' => '{1} Mein bisheriges Video in dieses Team übernehmen|[2,*] Meine bisherigen :count Videos in dieses Team übernehmen',
        'take_over_videos_helper' => 'Übernommene Videos gehören zum Team und werden über dessen Kanäle verteilt. In der Videoliste und der Statistik sieht weiterhin jede Person nur ihre eigenen Videos. Neue Uploads landen ab jetzt in diesem Team.',
    ],
    'register' => [
        'label' => 'Team anlegen',
    ],
    'members' => [
        'navigation_label' => 'Teammitglieder',
        'title' => 'Teammitglieder',
        'personal_heading' => 'Noch kein gemeinsames Team',
        'personal_description' => 'Um Familienmitglieder oder andere Personen per E-Mail einzuladen, lege zuerst ein Team an, zum Beispiel "Familie Müller". Uploads landen dann in diesem Team.',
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
        'transfer' => 'Inhaberschaft übergeben',
        'transfer_description' => 'Diese Person verwaltet danach das Team, seine Mitglieder und Kanäle. Du bleibst Mitglied und kannst das nicht selbst rückgängig machen.',
        'remove' => 'Entfernen',
        'revoke' => 'Zurückziehen',
        'delete' => 'Team löschen',
        'delete_description' => 'Nur Teams ohne Videos können gelöscht werden. Deine Uploads landen danach wieder in deinem persönlichen Bereich.',
    ],
    'notifications' => [
        'invited' => 'Einladung an :email gesendet',
        'joined' => 'Du bist dem Team :team beigetreten',
        'left' => 'Du hast das Team :team verlassen',
        'transferred' => ':name ist jetzt Inhaber des Teams',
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
        'personal_team_invite' => 'In deinen persönlichen Bereich kann niemand eingeladen werden. Lege dafür ein Team an.',
        'transfer_to_member' => 'Die Inhaberschaft kann nur an ein Mitglied eines gemeinsamen Teams übergehen.',
        'has_videos' => 'Das Team hat noch Videos und kann nicht gelöscht werden.',
    ],
    'mail' => [
        'subject' => 'Einladung in das Team :team',
        'heading' => 'Tritt :team bei',
        'intro_by' => ':name lädt dich in das Team :team ein.',
        'intro' => 'Du bist in das Team :team eingeladen.',
        'explanation' => 'Teammitglieder reichen ihre Videos gemeinsam über die Kanäle des Teams ein, jede Person mit eigener Anmeldung. Wenn du noch kein Konto hast, registriere dich zuerst mit dieser E-Mail-Adresse.',
        'button' => 'Einladung annehmen',
        'expires' => 'Die Einladung ist bis :date gültig.',
        'signature' => 'Viele Grüße, dein :app-Team',
    ],
];
