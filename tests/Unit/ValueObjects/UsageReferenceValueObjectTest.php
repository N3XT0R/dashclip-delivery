<?php

declare(strict_types=1);

namespace Tests\Unit\ValueObjects;

use App\Exceptions\ApplicationException;
use App\Exceptions\Assignment\InvalidUsageReferenceException;
use App\ValueObjects\UsageReferenceValueObject;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UsageReferenceValueObjectTest extends TestCase
{
    #[DataProvider('validReferences')]
    public function testNormalizesIndependentFields(
        ?string $text,
        ?string $url,
        ?string $expectedText,
        ?string $expectedUrl
    ): void {
        $usage = new UsageReferenceValueObject($text, $url);

        $this->assertSame($expectedText, $usage->reference);
        $this->assertSame($expectedUrl, $usage->videoUrl);
    }

    public static function validReferences(): array
    {
        $url = 'https://example.com/'.str_repeat('a', 2028);

        return [
            'empty' => [null, null, null, null],
            'whitespace' => ['  ', " \t ", null, null],
            'text' => [' Folge 401 ', null, 'Folge 401', null],
            'url' => [null, ' https://www.youtube.com/watch?v=abc ', null, 'https://www.youtube.com/watch?v=abc'],
            'both' => ['https://text.example', 'https://example.com', 'https://text.example', 'https://example.com'],
            'limits after normalization' => [' '.str_repeat('é', 255).' ', ' '.$url.' ', str_repeat('é', 255), $url],
        ];
    }

    #[DataProvider('invalidReferences')]
    public function testRejectsInvalidFields(?string $text, ?string $url, string $field): void
    {
        try {
            new UsageReferenceValueObject($text, $url);
            $this->fail('Invalid usage was accepted.');
        } catch (InvalidUsageReferenceException $exception) {
            $this->assertInstanceOf(ApplicationException::class, $exception);
            $this->assertSame($field, $exception->field);
        }
    }

    public static function invalidReferences(): array
    {
        return [
            'long text' => [str_repeat('é', 256), null, 'usage_reference'],
            'long url' => [null, 'https://example.com/'.str_repeat('a', 2030), 'usage_video_url'],
            'http' => [null, 'http://example.com', 'usage_video_url'],
            'missing host' => [null, 'https://', 'usage_video_url'],
            'script' => [null, 'javascript:alert(1)', 'usage_video_url'],
            'relative' => [null, '/video', 'usage_video_url'],
            'credentials' => [null, 'https://user:pass@example.com/video', 'usage_video_url'],
            'username' => [null, 'https://user@example.com', 'usage_video_url'],
            'space' => [null, 'https://example.com/a b', 'usage_video_url'],
            'control' => [null, "https://example.com/a\nb", 'usage_video_url'],
            'unicode space' => [null, "https://example.com/a\u{00a0}b", 'usage_video_url'],
        ];
    }
}
