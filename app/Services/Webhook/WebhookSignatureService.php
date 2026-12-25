<?php

declare(strict_types=1);

namespace App\Services\Webhook;

/**
 * Signs webhook bodies so receivers can check origin and freshness: an HMAC-SHA256 over
 * "<timestamp>.<body>" with the endpoint's secret.
 */
class WebhookSignatureService
{
    public const string HEADER_SIGNATURE = 'X-Dashclip-Signature';
    public const string HEADER_EVENT = 'X-Dashclip-Event';
    public const string HEADER_DELIVERY = 'X-Dashclip-Delivery';

    /**
     * @param string $secret the endpoint's secret
     * @param int $timestamp unix time of the attempt
     * @param string $body the exact request body
     * @return string header value in the form "t=<timestamp>,v1=<hex digest>"
     */
    public function sign(string $secret, int $timestamp, string $body): string
    {
        return sprintf('t=%d,v1=%s', $timestamp, hash_hmac('sha256', $timestamp.'.'.$body, $secret));
    }

    /**
     * @param string $secret the endpoint's secret
     * @param string $eventId stable id of the event, the same on every retry
     * @param string $event event type
     * @param int $timestamp unix time of the attempt
     * @param string $body the exact request body
     * @return array<string, string>
     */
    public function headers(string $secret, string $eventId, string $event, int $timestamp, string $body): array
    {
        return [
            'Content-Type' => 'application/json',
            self::HEADER_SIGNATURE => $this->sign($secret, $timestamp, $body),
            self::HEADER_EVENT => $event,
            self::HEADER_DELIVERY => $eventId,
        ];
    }
}
