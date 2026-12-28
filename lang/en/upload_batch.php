<?php

declare(strict_types=1);

return [
    'title' => 'Upload several videos',
    'action' => 'Upload several',
    'submit' => 'Submit all',
    'files' => [
        'heading' => 'Choose videos',
        'label' => 'Video files (MP4)',
        'limits' => 'Up to :files videos at once, :size GB in total at most. If one file fails, the others continue and you can repeat it on its own.',
        'too_large' => 'Together the videos are too large. Remove one and submit it separately afterwards.',
    ],
    'common' => [
        'heading' => 'Details for all',
        'description' => 'Applies to every video for which you enter nothing else below.',
    ],
    'videos' => [
        'heading' => 'Your videos',
        'overrides' => 'Leave empty to use the detail for all.',
        'scene' => 'Suggestion',
        'mark_start' => 'Set start here',
        'mark_end' => 'Set end here',
    ],
    'submitted' => '{1} One video submitted. You will get a message once it is processed.|[2,*] :count videos submitted. You will get a message once they are processed.',
    'failed' => '{1} One video could not be submitted. It is still in the form, please try again.|[2,*] :count videos could not be submitted. They are still in the form, please try again.',
];
