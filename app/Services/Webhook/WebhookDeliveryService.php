<?php

declare(strict_types=1);

namespace App\Services\Webhook;

use App\Enum\Webhook\WebhookDeliveryStatusEnum;
use App\Exceptions\Webhook\WebhookDeliveryFailedException;
use App\Exceptions\Webhook\WebhookTargetNotAllowedException;
use App\Models\WebhookDelivery;
use App\Repository\WebhookRepository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Sends one delivery to its endpoint and records the outcome of the attempt.
 */
readonly class WebhookDeliveryService
{
    public const int TIMEOUT_SECONDS = 10;

    public function __construct(
        private WebhookRepository $webhooks,
        private WebhookUrlGuard $guard,
        private WebhookSignatureService $signatures,
    ) {
    }

    /**
     * @param WebhookDelivery $delivery the delivery to send
     * @return void
     * @throws WebhookDeliveryFailedException when the attempt failed and may be retried
     * @throws WebhookTargetNotAllowedException when the endpoint is not a public HTTPS address
     */
    public function attempt(WebhookDelivery $delivery): void
    {
        $webhook = $delivery->webhook;

        try {
            $target = $this->guard->resolveTarget($webhook->url);
        } catch (WebhookTargetNotAllowedException $exception) {
            $this->webhooks->recordAttempt($delivery, WebhookDeliveryStatusEnum::FAILED, null, $exception->getMessage());

            throw $exception;
        }

        $body = (string) json_encode($delivery->payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $headers = $this->signatures->headers($webhook->secret, $delivery->event_id, $delivery->event, now()->getTimestamp(), $body);

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->withoutRedirecting()
                ->withHeaders($headers)
                // connect to the checked address, so a second lookup cannot point elsewhere
                ->withOptions(['curl' => [CURLOPT_RESOLVE => [sprintf('%s:%d:%s', $target['host'], $target['port'], $target['address'])]]])
                ->withBody($body, 'application/json')
                ->post($webhook->url);
        } catch (ConnectionException $exception) {
            $this->fail($delivery, null, 'Connection failed: '.$exception->getMessage());
        }

        if ($response->successful()) {
            $this->webhooks->recordAttempt($delivery, WebhookDeliveryStatusEnum::SUCCEEDED, $response->status(), null);

            return;
        }

        $this->fail($delivery, $response->status(), 'Endpoint answered with HTTP '.$response->status().'.');
    }

    /**
     * Gives up after the last retry.
     *
     * @param WebhookDelivery $delivery the delivery
     * @return void
     */
    public function giveUp(WebhookDelivery $delivery): void
    {
        $this->webhooks->markFailed($delivery);
    }

    /**
     * @throws WebhookDeliveryFailedException always
     */
    private function fail(WebhookDelivery $delivery, ?int $status, string $error): never
    {
        $this->webhooks->recordAttempt($delivery, WebhookDeliveryStatusEnum::PENDING, $status, $error);

        throw new WebhookDeliveryFailedException($error);
    }
}
