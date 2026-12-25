<?php

declare(strict_types=1);

return [
    'navigation_label' => 'Webhooks',
    'model_label' => 'Webhook',
    'plural_model_label' => 'Webhooks',
    'subheading' => 'Your own systems are notified as soon as something happens to your videos. Every notification is signed with the endpoint\'s secret and failed deliveries are retried a few times.',
    'empty_state' => 'Add an HTTPS address to receive notifications about uploads, processing and downloads of your videos.',
    'no_deliveries' => 'Nothing sent yet',
    'fields' => [
        'url' => 'Endpoint address',
        'url_helper' => 'An HTTPS address reachable from the internet. Addresses in private networks are not called.',
        'events' => 'Events',
        'is_active' => 'Active',
        'last_delivery' => 'Last delivery',
        'custom_secret' => 'Own secret (optional)',
        'custom_secret_helper' => 'For receiving systems that expect an HMAC secret of their own choice. At least 32 characters without spaces. Leave empty to have a secure secret generated.',
    ],
    'events' => [
        'video_upload_completed' => 'Upload completed',
        'video_processing_status_changed' => 'Processing status changed',
        'video_downloaded' => 'Video downloaded by a channel',
        'webhook_test' => 'Test event',
    ],
    'delivery_status' => [
        'pending' => 'Pending',
        'succeeded' => 'Delivered',
        'failed' => 'Failed',
    ],
    'deliveries' => [
        'time' => 'Time',
        'event' => 'Event',
        'status' => 'Status',
        'attempts' => 'Attempts',
        'response' => 'Response',
    ],
    'actions' => [
        'deliveries' => 'Deliveries',
        'secret' => 'Show secret',
        'send_test' => 'Send test event',
        'rotate_secret' => 'New secret',
        'rotate_secret_description' => 'The current secret stops working immediately. Enter your own or leave the field empty to have one generated. Update your receiving system with the new one.',
        'close' => 'Close',
    ],
    'secret' => [
        'intro' => 'Keep this secret private. It signs every notification to this endpoint.',
        'verify_heading' => 'How to check a notification',
        'verify_step_header' => 'Read the timestamp and the signature from the header',
        'verify_step_compute' => 'Compute the signature from the raw request body:',
        'verify_step_compare' => 'Compare both signatures in constant time and reject old timestamps, for example older than five minutes.',
        'verify_step_dedupe' => 'Retries carry the same event id. Process each id only once, it is sent in the header',
    ],
    'test' => [
        'heading' => 'Send test event',
        'description' => 'Sends a notification to this endpoint right away, even when it is inactive or did not subscribe to the event. Use it to try your system with every event while connecting it.',
        'event' => 'Simulate event',
        'submit' => 'Send now',
        'payload_heading' => 'Sent content',
        'payload_hint' => 'Example data in the real shape. The field "test": true marks test notifications, the id and time are new with every send. The attempt is listed under "Deliveries" and is not retried.',
        'succeeded' => 'Delivered, your endpoint answered with HTTP :status',
        'failed' => 'Delivery failed',
    ],
    'validation' => [
        'url' => 'Enter an absolute HTTPS address without user name, password or spaces.',
        'custom_secret' => 'The secret must not contain spaces.',
    ],
    'notifications' => [
        'secret_rotated' => 'New secret created',
    ],
];
