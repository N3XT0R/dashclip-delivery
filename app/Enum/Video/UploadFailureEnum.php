<?php

declare(strict_types=1);

namespace App\Enum\Video;

/**
 * Why a part of a resumable upload was refused.
 */
enum UploadFailureEnum: string
{
    case TooManyOpen = 'Too many unfinished uploads. Finish or cancel one first.';
    case Busy = 'Another request is still writing to this upload. Try again in a moment.';
    case WrongOffset = 'The offset does not match the stored bytes. Ask for the current offset and continue there.';
    case TooLong = 'The part is longer than the rest of the announced file.';
    case WrongContent = 'The received file does not match the announced checksum. The upload was discarded.';
    case NoVideo = 'The received file is not a supported video (mp4, mov, mkv). The upload was discarded.';
}
