<?php

declare(strict_types=1);

return [
    'title' => 'Download center',
    'heading' => 'My ZIP requests',
    'retention' => 'ZIPs are available for one day from the request. The request stays visible for one more day.',
    'empty' => 'No ZIP requests in the last two days',
    'archive' => 'Archive',
    'created' => 'Requested',
    'expires' => 'Download deadline',
    'status' => 'Status',
    'packed' => 'In ZIP',
    'skipped' => 'Skipped',
    'contents' => 'View contents',
    'removed' => 'Offer no longer available',
    'retry' => 'Request again',
    'confirm' => 'We will check your original selection again. Only available videos will go into the new ZIP.',
    'unavailable' => 'None of these videos are still available. Check My Offers.',
    'states' => [
        'preparing' => 'Preparing',
        'ready' => 'Ready',
        'partial' => 'Partially ready',
        'failed' => 'Failed',
        'expired' => 'Expired',
    ],
    'hints' => [
        'preparing' => 'This list updates automatically.',
        'ready' => 'All videos were packed.',
        'partial' => 'View the contents to see which videos were skipped.',
        'failed' => 'No ZIP was created. Try again or check My Offers.',
        'expired' => 'The ZIP is no longer available. Request the selection again.',
    ],
];
