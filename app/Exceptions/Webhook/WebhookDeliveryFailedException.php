<?php

declare(strict_types=1);

namespace App\Exceptions\Webhook;

/**
 * An attempt to deliver an event failed and may be retried.
 */
final class WebhookDeliveryFailedException extends WebhookException
{
}
