<?php

declare(strict_types=1);

namespace Tests\Unit\Enum\Webhook;

use App\Enum\Webhook\WebhookDeliveryStatusEnum;
use App\Enum\Webhook\WebhookEventEnum;
use Tests\TestCase;

final class WebhookEnumsTest extends TestCase
{
    public function testTestEventCannotBeSubscribedTo(): void
    {
        app()->setLocale('en');

        $this->assertSame([
            'video.upload_completed' => 'Upload completed',
            'video.processing_status_changed' => 'Processing status changed',
            'video.downloaded' => 'Video downloaded by a channel',
        ], WebhookEventEnum::subscribableOptions());
        $this->assertSame('Test event', WebhookEventEnum::TEST->label());
    }

    public function testDeliveryStatesHaveLabelsAndColors(): void
    {
        $this->assertSame(
            ['warning', 'success', 'danger'],
            array_map(static fn (WebhookDeliveryStatusEnum $status): string => $status->color(), WebhookDeliveryStatusEnum::cases())
        );
        $this->assertSame(__('webhooks.delivery_status.failed'), WebhookDeliveryStatusEnum::FAILED->label());
    }
}
