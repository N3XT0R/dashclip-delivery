<?php

declare(strict_types=1);

namespace Tests\Integration\Mail;

use App\Enum\Video\DeliveredVersionEnum;
use App\Models\Channel;
use App\Models\User;
use App\Models\Video;
use App\Notifications\VideoVersionSwitchedNotification;
use Tests\DatabaseTestCase;

final class VideoVersionSwitchedMailTest extends DatabaseTestCase
{
    public function testTheMailNamesTheVideoAndNewDeliveredVersion(): void
    {
        $video = Video::factory()->create(['original_name' => 'Road clip.mp4']);
        $channel = Channel::factory()->create(['name' => 'Road Channel']);
        $user = User::factory()->create();
        $notification = new VideoVersionSwitchedNotification($video, $channel, DeliveredVersionEnum::BLURRED);

        $mail = $notification->toMail($user);
        $html = $mail->render();

        self::assertTrue($mail->hasTo($user->email));
        self::assertStringContainsString('Road clip.mp4', $html);
        self::assertStringContainsString('Road Channel', $html);
        self::assertStringContainsString(e(DeliveredVersionEnum::BLURRED->label()), $html);
    }
}
