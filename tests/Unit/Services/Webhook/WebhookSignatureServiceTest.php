<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Webhook;

use App\Services\Webhook\WebhookSignatureService;
use Tests\TestCase;

final class WebhookSignatureServiceTest extends TestCase
{
    public function testSignatureIsAnHmacOverTimestampAndBody(): void
    {
        $signature = (new WebhookSignatureService())->sign('secret', 1700000000, '{"a":1}');

        $this->assertSame(
            't=1700000000,v1='.hash_hmac('sha256', '1700000000.{"a":1}', 'secret'),
            $signature
        );
    }

    public function testHeadersCarryEventDeliveryIdAndSignature(): void
    {
        $headers = (new WebhookSignatureService())->headers('secret', 'event-id', 'video.downloaded', 1700000000, '{}');

        $this->assertSame('application/json', $headers['Content-Type']);
        $this->assertSame('video.downloaded', $headers['X-Dashclip-Event']);
        $this->assertSame('event-id', $headers['X-Dashclip-Delivery']);
        $this->assertStringStartsWith('t=1700000000,v1=', $headers['X-Dashclip-Signature']);
    }
}
