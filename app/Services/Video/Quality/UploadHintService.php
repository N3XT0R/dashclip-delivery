<?php

declare(strict_types=1);

namespace App\Services\Video\Quality;

use App\Constants\Config\UploadHintConfigEntry;
use App\DTO\Video\UploadHintDto;
use App\Repository\PostRepository;
use App\Services\Blog\BlogPresentationService;
use App\Services\Contracts\ConfigServiceInterface;
use Carbon\CarbonInterval;

/**
 * Hints before an upload is submitted. They only advise and never keep anyone from submitting.
 */
final readonly class UploadHintService
{
    /** Blog guides by hint and language; a guide that is not published is not linked. */
    private const array GUIDES = [
        'long' => ['de' => 'den-richtigen-ausschnitt-waehlen', 'en' => 'choosing-the-right-section'],
        'short' => ['de' => 'gute-einsendungen', 'en' => 'what-makes-a-good-submission'],
        'resolution' => ['de' => 'aufloesung-bitrate-bildrate', 'en' => 'resolution-bitrate-frame-rate'],
        'note' => ['de' => 'die-beschreibung-schreiben', 'en' => 'writing-the-description'],
    ];

    public function __construct(
        private ConfigServiceInterface $config,
        private PostRepository $posts,
        private BlogPresentationService $blog,
    ) {
    }

    /**
     * @param int $duration length of the video in seconds
     * @param int $selected length of the chosen section in seconds
     * @param int|null $resolution shorter side in pixels, null when unknown
     * @param string|null $note description of the submitter
     * @return list<UploadHintDto>
     */
    public function hints(int $duration, int $selected, ?int $resolution, ?string $note): array
    {
        $minSeconds = $this->threshold(
            UploadHintConfigEntry::MIN_SECONDS,
            UploadHintConfigEntry::DEFAULT_MIN_SECONDS,
        );
        $maxSeconds = $this->threshold(
            UploadHintConfigEntry::MAX_SECONDS,
            UploadHintConfigEntry::DEFAULT_MAX_SECONDS,
        );
        $minResolution = $this->threshold(
            UploadHintConfigEntry::MIN_RESOLUTION,
            UploadHintConfigEntry::DEFAULT_MIN_RESOLUTION,
        );

        $hints = [];
        if ($maxSeconds > 0 && $duration > $maxSeconds && $selected >= $duration) {
            $hints[] = $this->hint('long', ['length' => CarbonInterval::seconds($maxSeconds)->cascade()->forHumans()]);
        }
        if ($selected > 0 && $selected < $minSeconds) {
            $hints[] = $this->hint('short', ['seconds' => $minSeconds]);
        }
        if ($resolution !== null && $resolution < $minResolution) {
            $hints[] = $this->hint('resolution', ['resolution' => $resolution, 'minimum' => $minResolution]);
        }
        if (blank($note)) {
            $hints[] = $this->hint('note');
        }

        return $hints;
    }

    private function threshold(string $key, int $default): int
    {
        return (int) $this->config->get($key, 'default', $default);
    }

    /**
     * @param array<string, int|string> $replace
     */
    private function hint(string $name, array $replace = []): UploadHintDto
    {
        $locale = app()->getLocale() === 'de' ? 'de' : 'en';
        $slug = self::GUIDES[$name][$locale];

        return new UploadHintDto(
            __('upload_hints.' . $name, $replace),
            $this->posts->findPublishedBySlug($locale, $slug) === null
                ? null
                : $this->blog->url('show', $locale, ['slug' => $slug]),
        );
    }
}
