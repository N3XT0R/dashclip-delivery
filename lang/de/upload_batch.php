<?php

declare(strict_types=1);

return [
    'title' => 'Mehrere Videos hochladen',
    'action' => 'Mehrere hochladen',
    'submit' => 'Alle einreichen',
    'files' => [
        'heading' => 'Videos auswählen',
        'label' => 'Videodateien (MP4)',
        'limits' => 'Bis zu :files Videos auf einmal, zusammen höchstens :size GB. Schlägt eine Datei fehl, laden die anderen weiter und du kannst sie einzeln wiederholen.',
        'too_large' => 'Die Videos sind zusammen zu groß. Entferne eines und reiche es danach einzeln ein.',
    ],
    'common' => [
        'heading' => 'Angaben für alle',
        'description' => 'Gilt für jedes Video, bei dem du unten nichts anderes einträgst.',
    ],
    'videos' => [
        'heading' => 'Deine Videos',
        'overrides' => 'Leer lassen, um die Angabe für alle zu übernehmen.',
        'scene' => 'Vorschlag',
        'mark_start' => 'Start hier setzen',
        'mark_end' => 'Ende hier setzen',
    ],
    'submitted' => '{1} Ein Video eingereicht. Du bekommst eine Nachricht, sobald es verarbeitet ist.|[2,*] :count Videos eingereicht. Du bekommst eine Nachricht, sobald sie verarbeitet sind.',
    'failed' => '{1} Ein Video konnte nicht eingereicht werden. Es steht noch im Formular, versuche es noch einmal.|[2,*] :count Videos konnten nicht eingereicht werden. Sie stehen noch im Formular, versuche es noch einmal.',
];
