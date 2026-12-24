<?php

declare(strict_types=1);

namespace Tests\Integration\Providers;

use App\Facades\Cfg;
use App\Services\Mail\Scanner\Contracts\MessageStrategyInterface;
use App\Services\Mail\Scanner\Handlers\BounceHandler;
use App\Services\Mail\Scanner\Handlers\InboundHandler;
use App\Services\Mail\Scanner\Handlers\ReplyHandler;
use App\Services\Mail\Scanner\MailReplyScanner;
use Mockery;
use Tests\DatabaseTestCase;
use Webklex\IMAP\Facades\Client;
use Webklex\PHPIMAP\Client as ImapClient;
use Webklex\PHPIMAP\Folder;
use Webklex\PHPIMAP\Message;
use Webklex\PHPIMAP\Query\WhereQuery;
use Webklex\PHPIMAP\Support\MessageCollection;

/**
 * The mailbox scanner answers replies only while a FAQ address is configured.
 */
final class MailReplyScannerRegistrationTest extends DatabaseTestCase
{
    /** @var array<string, int> handled messages per handler */
    private array $handled = [];

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('app.debug', true);
        foreach ([BounceHandler::class, InboundHandler::class, ReplyHandler::class] as $handler) {
            $this->app->instance($handler, $this->recordingHandler($handler));
        }
    }

    public function testRepliesAreHandledWhileAFaqAddressIsConfigured(): void
    {
        Cfg::set('faq_email', 'faq@example.com', 'email');

        $this->scanOneMessage();

        self::assertSame(1, $this->handled[ReplyHandler::class] ?? 0);
    }

    public function testRepliesAreLeftAloneWithoutAFaqAddress(): void
    {
        Cfg::set('faq_email', '', 'email');

        $this->scanOneMessage();

        self::assertSame(0, $this->handled[ReplyHandler::class] ?? 0);
        self::assertSame(1, $this->handled[InboundHandler::class] ?? 0);
    }

    private function scanOneMessage(): void
    {
        $message = Mockery::mock(Message::class);
        $message->shouldReceive('setFlag')->with('Seen')->once();
        $query = Mockery::mock(WhereQuery::class);
        $query->shouldReceive('unseen')->andReturn($query);
        $query->shouldReceive('get')->andReturn(new MessageCollection([$message]));
        $inbox = Mockery::mock(Folder::class);
        $inbox->shouldReceive('messages')->andReturn($query);
        $client = Mockery::mock(ImapClient::class);
        $client->shouldReceive('connect')->once();
        $client->shouldReceive('getFolder')->with('INBOX')->andReturn($inbox);
        Client::shouldReceive('account')->once()->andReturn($client);

        $this->app->make(MailReplyScanner::class)->scan();
    }

    private function recordingHandler(string $name): MessageStrategyInterface
    {
        $handled = &$this->handled;

        return new class ($name, $handled) implements MessageStrategyInterface {
            /** @param array<string, int> $handled */
            public function __construct(private readonly string $name, private array &$handled)
            {
            }

            public function matches(Message $message): bool
            {
                return true;
            }

            public function handle(Message $message): void
            {
                $this->handled[$this->name] = ($this->handled[$this->name] ?? 0) + 1;
            }
        };
    }
}
