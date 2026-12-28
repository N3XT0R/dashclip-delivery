<?php

declare(strict_types=1);

namespace App\Services\Help;

use App\Exceptions\Help\HelpSyncFailedException;
use App\Repository\HelpRepository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Copies the texts of the help site for the search in the portal.
 */
final readonly class HelpSyncService
{
    private const string FILE = '/llms-full.txt';

    private const int TIMEOUT_SECONDS = 20;

    public function __construct(private HelpPageParserService $parser, private HelpRepository $help)
    {
    }

    /**
     * @return int number of sections that can be searched now
     * @throws HelpSyncFailedException when the site does not answer or sends nothing usable
     */
    public function sync(): int
    {
        $site = rtrim((string) config('services.help.url'), '/');

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->withoutRedirecting()->get($site . self::FILE);
        } catch (ConnectionException $exception) {
            throw new HelpSyncFailedException('The help site did not answer.', previous: $exception);
        }

        $sections = $response->ok() ? $this->parser->parse($response->body(), $site) : [];
        if ($sections === []) {
            throw new HelpSyncFailedException('The help site sent no texts, status ' . $response->status() . '.');
        }
        $this->help->replaceSections($sections);

        return count($sections);
    }
}
