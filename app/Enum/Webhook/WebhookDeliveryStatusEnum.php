<?php

declare(strict_types=1);

namespace App\Enum\Webhook;

/**
 * State of one event sent to one endpoint.
 */
enum WebhookDeliveryStatusEnum: string
{
    case PENDING = 'pending';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';

    public function label(): string
    {
        return __('webhooks.delivery_status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDING => 'warning',
            self::SUCCEEDED => 'success',
            self::FAILED => 'danger',
        };
    }
}
