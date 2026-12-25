<?php

declare(strict_types=1);

namespace App\Services\Webhook;

/**
 * Looks up the addresses of an endpoint host. Kept apart so the address check can be tested
 * without a name server.
 */
class WebhookHostResolver
{
    /**
     * @param string $host host name or address literal
     * @return list<string> IPv4 and IPv6 addresses, empty if the name does not resolve
     */
    public function resolve(string $host): array
    {
        $literal = trim($host, '[]');
        if (filter_var($literal, FILTER_VALIDATE_IP) !== false) {
            return [$literal];
        }

        $ipv4 = gethostbynamel($host) ?: [];
        $ipv6 = array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6');

        return array_values(array_unique([...$ipv4, ...$ipv6]));
    }
}
