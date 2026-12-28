<?php

declare(strict_types=1);

namespace App\Services\Help;

use App\DTO\Help\HelpSectionDto;
use Illuminate\Support\Str;
use Normalizer;

/**
 * Splits the machine-readable text of the help site into its sections.
 *
 * The file joins all pages; each one starts with a header that names its address. The anchors follow
 * the rules of VitePress, which builds the site.
 */
final class HelpPageParserService
{
    /**
     * @param string $site address of the help site; pages of other hosts are ignored
     * @return list<HelpSectionDto>
     */
    public function parse(string $text, string $site): array
    {
        $parts = preg_split('/^---\R(?=url: )/m', $text) ?: [];
        $sections = [];
        foreach ($parts as $part) {
            if (preg_match('/^url: (\S+)\R.*?^---\R(.*)$/ms', $part, $match) !== 1) {
                continue;
            }
            $path = Str::after($match[1], $site . '/');
            if ($path === $match[1]) {
                continue;
            }
            array_push($sections, ...$this->page($match[2], $site . '/' . preg_replace(
                ['/\.md$/', '/(^|\/)index$/'],
                ['', '$1'],
                $path,
            ), str_starts_with($path, 'en/') || $path === 'en.md' ? 'en' : 'de'));
        }

        return $sections;
    }

    /**
     * @return list<HelpSectionDto>
     */
    private function page(string $markdown, string $url, string $locale): array
    {
        $title = '';
        $blocks = [['heading' => '', 'anchor' => '', 'lines' => []]];
        $used = [];
        $isCode = false;

        foreach (preg_split('/\R/', $markdown) ?: [] as $line) {
            $isCode = str_starts_with(ltrim($line), '```') ? !$isCode : $isCode;
            if ($isCode || preg_match('/^(#{1,4}) (.+)$/', $line, $match) !== 1) {
                $blocks[array_key_last($blocks)]['lines'][] = $line;
                continue;
            }

            $heading = $this->inline($match[2]);
            if ($match[1] === '#') {
                $title = $title === '' ? $heading : $title;
                continue;
            }
            $slug = $this->slug($heading);
            $number = $used[$slug] = ($used[$slug] ?? -1) + 1;
            $blocks[] = [
                'heading' => $heading,
                'anchor' => '#' . $slug . ($number > 0 ? '-' . $number : ''),
                'lines' => [],
            ];
        }

        $sections = [];
        foreach ($blocks as $block) {
            $content = $this->plain(implode("\n", $block['lines']));
            if ($title !== '' && ($content !== '' || $block['heading'] !== '')) {
                $sections[] = new HelpSectionDto(
                    $locale,
                    $url . $block['anchor'],
                    $title,
                    $block['heading'] !== '' ? $block['heading'] : $title,
                    $content,
                );
            }
        }

        return $sections;
    }

    /** Anchor of a heading as VitePress writes it. */
    private function slug(string $heading): string
    {
        $slug = (string) preg_replace('/\p{M}/u', '', (string) Normalizer::normalize($heading, Normalizer::FORM_KD));
        $slug = (string) preg_replace('/[\s~`!@#$%^&*()\-_+=\[\]{}|\\\\;:"\'“”‘’<>,.?\/\x00-\x1f]+/u', '-', $slug);
        $slug = (string) preg_replace('/^(\d)/', '_$1', trim($slug, '-'));

        return Str::lower($slug);
    }

    /** Readable text without the marks of Markdown blocks such as lists, quotes and tables. */
    private function plain(string $markdown): string
    {
        return $this->inline((string) preg_replace(
            ['/^\s*(?::::.*|```.*|---|\|[\s:|-]+\|)$/m', '/^\s*(?:>\s*)?\\\\?\[![A-Z]+\]/m',
                '/^\s*(?:>|[-*]|\d+\.)\s+/m', '/\s*\|\s*/'],
            ['', '', '', ' '],
            $markdown,
        ));
    }

    /** Readable text without links and emphasis, on one line. */
    private function inline(string $markdown): string
    {
        $text = (string) preg_replace(
            ['/!?\[([^\]]*)\]\([^)]*\)/', '/\*\*|`|<[^>]+>/'],
            ['$1', ''],
            $markdown,
        );

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
