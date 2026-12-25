<?php

declare(strict_types=1);

return [
    'action' => 'Team notes',
    'heading' => 'Team notes',
    'description' => 'Only people with access to this channel see these notes. Notes and ratings change neither the offer nor its deadline.',
    'submit' => 'Add note',
    'column' => 'Team',
    'notes_heading' => 'Comments and ratings',
    'no_notes' => 'No notes yet.',
    'watchlist_heading' => 'Shared watchlist',
    'no_watchlist_history' => 'Nobody has put this offer on the watchlist yet.',
    'watchlist_added' => 'Put on the watchlist',
    'watchlist_removed' => 'Taken off the watchlist',
    'by' => 'by :name',
    'former_member' => 'former member',
    'rating_aria' => 'Rated :rating of 5',
    'saved' => 'Note added',
    'access_denied' => 'You no longer have access to this channel.',
    'fields' => [
        'body' => 'Comment',
        'rating' => 'Rating',
        'no_rating' => 'No rating',
    ],
    'validation' => [
        'empty' => 'Enter a comment or choose a rating.',
        'too_long' => 'The comment must not exceed 2000 characters.',
        'rating' => 'Choose a rating from one to five stars.',
    ],
];
