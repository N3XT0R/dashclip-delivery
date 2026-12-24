<?php

declare(strict_types=1);

return [
    'action' => 'Erneut einreichen',
    'heading' => 'Video erneut einreichen',
    'confirm' => 'Erneut einreichen',
    'rules' => 'Ein Video kann einmal erneut eingereicht werden, frühestens 4 Wochen nach dem Ende des letzten Angebots. Kanäle, die es heruntergeladen oder zurückgegeben haben, bekommen es nicht noch einmal; abgelaufene Angebote nur im Rahmen der Angebotsrunden. Der bisherige Verlauf bleibt erhalten.',
    'done' => 'Das Video ist wieder in der Verteilung und wird beim nächsten Lauf höchstens einmal neu angeboten.',
    'failed' => 'Das Video kann nicht erneut eingereicht werden.',
    'states' => [
        'allowed' => 'Das Video ist noch verfügbar und kann erneut eingereicht werden. :count Kanal/Kanäle kommen dafür noch infrage.',
        'not_permitted' => 'Nur wer das Video eingereicht hat, kann es erneut einreichen.',
        'still_in_distribution' => 'Das Video ist noch in der Verteilung oder hat ein offenes Angebot.',
        'already_resubmitted' => 'Das Video wurde bereits einmal erneut eingereicht.',
        'never_distributed' => 'Das Video wurde nie verteilt; es wurde gelöscht, bevor es angeboten wurde.',
        'files_removed' => 'Die Dateien des Videos wurden bereits entfernt. Bitte das Video neu hochladen.',
        'waiting_period' => 'Erneut einreichen ist ab dem :date möglich (4 Wochen nach dem Ende des letzten Angebots).',
        'no_channel_left' => 'Es gibt keinen Kanal mehr, dem das Video noch angeboten werden darf.',
    ],
];
