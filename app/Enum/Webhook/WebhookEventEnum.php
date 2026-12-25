<?php

declare(strict_types=1);

namespace App\Enum\Webhook;

/**
 * Events a team can receive at its webhook endpoints. The value is the `type` in the payload.
 */
enum WebhookEventEnum: string
{
    case UPLOAD_COMPLETED = 'video.upload_completed';
    case PROCESSING_STATUS_CHANGED = 'video.processing_status_changed';
    case DOWNLOADED = 'video.downloaded';
    case TEST = 'webhook.test';

    public function label(): string
    {
        // a dot in a translation key opens a nested level, so the keys use underscores
        return __('webhooks.events.'.str_replace('.', '_', $this->value));
    }

    /**
     * Events a test can simulate: the test event first, then every real one.
     *
     * @return array<string, string> event value => label
     */
    public static function testOptions(): array
    {
        return [self::TEST->value => self::TEST->label(), ...self::subscribableOptions()];
    }

    /**
     * Events an endpoint can subscribe to; the test event is only sent on request.
     *
     * @return array<string, string> event value => label
     */
    public static function subscribableOptions(): array
    {
        $options = [];
        foreach (self::cases() as $event) {
            if ($event !== self::TEST) {
                $options[$event->value] = $event->label();
            }
        }

        return $options;
    }
}
