<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Webhook;

use App\Exceptions\Webhook\WebhookTargetNotAllowedException;
use App\Services\Webhook\WebhookHostResolver;
use App\Services\Webhook\WebhookUrlGuard;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class WebhookUrlGuardTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function shapes(): array
    {
        return [
            'https' => ['https://hooks.example.com/in', true],
            'https with port' => ['https://hooks.example.com:8443/in', true],
            'http' => ['http://hooks.example.com/in', false],
            'no scheme' => ['hooks.example.com/in', false],
            'user and password' => ['https://user:pass@hooks.example.com/in', false],
            'user only' => ['https://user@hooks.example.com/in', false],
            'whitespace' => ['https://hooks.example.com/a b', false],
        ];
    }

    #[DataProvider('shapes')]
    public function testOnlyAbsoluteHttpsAddressesWithoutCredentialsHaveTheAllowedShape(string $url, bool $allowed): void
    {
        $this->assertSame($allowed, $this->guard([])->hasAllowedShape($url));
    }

    public function testPublicAddressIsReturnedAsTheConnectionTarget(): void
    {
        $target = $this->guard(['93.184.216.34'])->resolveTarget('https://hooks.example.com:8443/in');

        $this->assertSame(['host' => 'hooks.example.com', 'port' => 8443, 'address' => '93.184.216.34'], $target);
    }

    /**
     * @return array<string, array{list<string>}>
     */
    public static function blockedAddresses(): array
    {
        return [
            'loopback' => [['127.0.0.1']],
            'private' => [['10.0.0.5']],
            'link local' => [['169.254.169.254']],
            'ipv6 loopback' => [['::1']],
            'one of several private' => [['93.184.216.34', '192.168.1.10']],
            'unresolvable' => [[]],
        ];
    }

    /**
     * @param list<string> $addresses
     */
    #[DataProvider('blockedAddresses')]
    public function testNonPublicOrUnresolvableHostsAreRejected(array $addresses): void
    {
        $this->expectException(WebhookTargetNotAllowedException::class);

        $this->guard($addresses)->resolveTarget('https://hooks.example.com/in');
    }

    public function testWrongShapeIsRejectedBeforeAnyLookup(): void
    {
        $resolver = Mockery::mock(WebhookHostResolver::class);
        $resolver->shouldNotReceive('resolve');

        $this->expectException(WebhookTargetNotAllowedException::class);

        (new WebhookUrlGuard($resolver))->resolveTarget('http://hooks.example.com/in');
    }

    public function testResolverReturnsAddressLiteralsUnchanged(): void
    {
        $resolver = new WebhookHostResolver();

        $this->assertSame(['127.0.0.1'], $resolver->resolve('127.0.0.1'));
        $this->assertSame(['::1'], $resolver->resolve('[::1]'));
    }

    public function testResolverLooksUpHostNames(): void
    {
        $this->assertContains('127.0.0.1', (new WebhookHostResolver())->resolve('localhost'));
    }

    /**
     * @param list<string> $addresses
     */
    private function guard(array $addresses): WebhookUrlGuard
    {
        $resolver = Mockery::mock(WebhookHostResolver::class);
        $resolver->allows('resolve')->andReturn($addresses);

        return new WebhookUrlGuard($resolver);
    }
}
