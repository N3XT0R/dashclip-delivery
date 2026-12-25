<?php

declare(strict_types=1);

namespace App\Exceptions\Webhook;

/**
 * The endpoint is not a public HTTPS address, so nothing is sent to it.
 */
final class WebhookTargetNotAllowedException extends WebhookException
{
}
