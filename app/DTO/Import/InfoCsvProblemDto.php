<?php

declare(strict_types=1);

namespace App\DTO\Import;

/**
 * One reason why an info CSV cannot be imported.
 */
final readonly class InfoCsvProblemDto
{
    /**
     * @param string $file name of the CSV file inside the archive
     * @param int|null $line line of the record, null when the whole file is affected
     * @param string $reason key below webdav.csv_errors
     * @param array<string, string> $parameters replacements for the translated reason
     */
    public function __construct(
        public string $file,
        public ?int $line,
        public string $reason,
        public array $parameters = [],
    ) {
    }

    /**
     * Translated description of the problem, including file and line.
     *
     * @return string
     */
    public function message(): string
    {
        $reason = __('webdav.csv_errors.'.$this->reason, $this->parameters);

        if ($this->line === null) {
            return __('webdav.csv_errors.in_file', ['file' => $this->file, 'reason' => $reason]);
        }

        return __(
            'webdav.csv_errors.in_line',
            ['file' => $this->file, 'line' => (string)$this->line, 'reason' => $reason]
        );
    }

    /**
     * Plain form of the problem for storing it with a notification.
     *
     * @return array{file: string, line: int|null, reason: string, parameters: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'file' => $this->file,
            'line' => $this->line,
            'reason' => $this->reason,
            'parameters' => $this->parameters,
        ];
    }
}
