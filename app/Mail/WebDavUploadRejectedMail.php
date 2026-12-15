<?php

declare(strict_types=1);

namespace App\Mail;

use App\DTO\Import\InfoCsvProblemDto;
use App\Models\User;

/**
 * Tells the uploader why a WebDAV archive was not taken over.
 */
final class WebDavUploadRejectedMail extends AbstractLoggedMail
{
    protected string $subjectLine;

    /**
     * @param User $user uploader of the archive
     * @param string $archive file name of the rejected archive
     * @param list<InfoCsvProblemDto> $problems reasons for the rejection
     */
    public function __construct(
        public User $user,
        public string $archive,
        public array $problems,
    ) {
        $this->subjectLine = __('mails.webdav_upload_rejected.subject', ['archive' => $archive]);
    }

    protected function viewName(): string
    {
        return 'emails.webdav-upload-rejected';
    }

    /**
     * @return array{user: User, archive: string, messages: list<string>, exampleUrl: string}
     */
    protected function viewData(): array
    {
        return [
            'user' => $this->user,
            'archive' => $this->archive,
            'messages' => array_map(static fn (InfoCsvProblemDto $problem): string => $problem->message(), $this->problems),
            'exampleUrl' => asset(__('webdav.guide.example_file')),
        ];
    }
}
