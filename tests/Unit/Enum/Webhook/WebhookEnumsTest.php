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
        $this->assertSame([
            'video.upload_completed' => __('webhooks.events.video.upload_completed'),
            'video.processing_status_changed' => __('webhooks.events.video.processing_status_changed'),
            'video.downloaded' => __('webhooks.events.video.downloaded'),
        ], WebhookEventEnum::subscribableOptions());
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
