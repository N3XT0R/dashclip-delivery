<?php

declare(strict_types=1);

namespace App\Services\Webhook;

use App\Exceptions\Webhook\WebhookTargetNotAllowedException;

/**
 * Lets events go only to public HTTPS endpoints, so a webhook cannot reach the platform's own
 * network.
 */
readonly class WebhookUrlGuard
{
    public function __construct(private WebhookHostResolver $resolver)
    {
    }

    /**
     * Whether the address has the allowed shape: absolute HTTPS with a host and no credentials.
     *
     * @param string $url the endpoint address
     * @return bool
     */
    public function hasAllowedShape(string $url): bool
    {
        $parts = parse_url($url);
        if ($parts === false || preg_match('/\s/', $url) === 1) {
            return false;
        }

        $isHttps = strtolower($parts['scheme'] ?? '') === 'https';
        $hasHost = ($parts['host'] ?? '') !== '';
        $hasCredentials = isset($parts['user']) || isset($parts['pass']);

        return $isHttps && $hasHost && !$hasCredentials;
    }

    /**
     * Resolves the host and returns one public address to connect to.
     *
     * @param string $url the endpoint address
     * @return array{host: string, port: int, address: string}
     * @throws WebhookTargetNotAllowedException when the address is not HTTPS or resolves to a
     *         private, loopback or reserved address
     */
    public function resolveTarget(string $url): array
    {
        if (!$this->hasAllowedShape($url)) {
            throw new WebhookTargetNotAllowedException('The endpoint must be an absolute HTTPS address.');
        }

        $parts = parse_url($url);
        $host = (string) $parts['host'];
        $addresses = $this->resolver->resolve($host);
        if ($addresses === []) {
            throw new WebhookTargetNotAllowedException('The endpoint host does not resolve.');
        }

        foreach ($addresses as $address) {
            if (!$this->isPublic($address)) {
                throw new WebhookTargetNotAllowedException('The endpoint resolves to a non-public address.');
            }
        }

        return ['host' => $host, 'port' => (int) ($parts['port'] ?? 443), 'address' => $addresses[0]];
    }

    private function isPublic(string $address): bool
    {
        return filter_var(
            $address,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}
