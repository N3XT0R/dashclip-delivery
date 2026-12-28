<?php

declare(strict_types=1);

namespace App\Services\Video;

use App\Application\Video\UploadVideoUseCase;
use App\Enum\Video\UploadFailureEnum;
use App\Exceptions\Video\UploadRefusedException;
use App\Models\UploadSession;
use App\Models\User;
use App\Models\Video;
use App\Repository\UploadSessionRepository;
use App\Support\VideoUploadLimit;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Collects a file that arrives in parts and hands it to the normal upload once it is complete.
 */
final readonly class ResumableUploadService
{
    /** Every received part extends the session by this time. */
    private const int LIFETIME_HOURS = 24;

    private const int MAX_OPEN_PER_USER = 5;

    /** Longer than one part may take, including the hand-over of the finished file. */
    private const int LOCK_SECONDS = 1800;

    public function __construct(
        private UploadSessionRepository $sessions,
        private UploadVideoUseCase $uploadVideo,
    ) {
    }

    /**
     * Open an upload, or return the session of an earlier attempt to send the same file.
     *
     * @param array{length: int|string, filename: string, sha256?: string|null, start_sec: int|string,
     *     end_sec: int|string} $file
     * @throws UploadRefusedException when the user has too many unfinished uploads
     */
    public function open(User $user, array $file): UploadSession
    {
        $hash = $file['sha256'] ?? null;

        return Cache::lock('upload-open:' . $user->getKey(), 10)->block(5, function () use ($user, $file, $hash) {
            $earlier = $hash === null ? null : $this->sessions->findSameFile($user, $hash, (int) $file['length']);
            if ($earlier instanceof UploadSession) {
                return $earlier;
            }

            if ($this->sessions->countOpen($user) >= self::MAX_OPEN_PER_USER) {
                throw new UploadRefusedException(UploadFailureEnum::TooManyOpen);
            }

            return $this->sessions->create($user, [
                'original_name' => $file['filename'],
                'hash' => $hash,
                'total_bytes' => (int) $file['length'],
                'start_sec' => (int) $file['start_sec'],
                'end_sec' => (int) $file['end_sec'],
                'expires_at' => now()->addHours(self::LIFETIME_HOURS),
            ]);
        });
    }

    /**
     * Append a part. The last one creates the video.
     *
     * The offset is stored last: when the hand-over fails, the client repeats the last part.
     *
     * @param resource $content
     * @throws UploadRefusedException when the part does not fit or the finished file is not accepted
     */
    public function append(UploadSession $session, int $offset, $content): UploadSession
    {
        $lock = $this->lock($session);
        if (!$lock->get()) {
            throw new UploadRefusedException(UploadFailureEnum::Busy);
        }

        try {
            $session->refresh();
            if ($offset !== $session->received_bytes) {
                throw new UploadRefusedException(UploadFailureEnum::WrongOffset);
            }
            if ($session->isComplete()) {
                return $session;
            }

            $received = $offset + $this->write($session, $offset, $content);
            $video = $received === $session->total_bytes ? $this->finish($session) : null;
            $session->update([
                'received_bytes' => $received,
                'video_id' => $video?->getKey(),
                'expires_at' => now()->addHours(self::LIFETIME_HOURS),
            ]);

            return $session;
        } finally {
            $lock->release();
        }
    }

    /**
     * Forget an upload and remove what was received so far. A finished video stays.
     *
     * @throws UploadRefusedException while a part is being written
     */
    public function cancel(UploadSession $session): void
    {
        if (!$this->lock($session)->get(fn (): bool => $this->discard($session))) {
            throw new UploadRefusedException(UploadFailureEnum::Busy);
        }
    }

    /**
     * @return int number of removed sessions
     */
    public function removeExpired(): int
    {
        return $this->sessions->expired()
            ->filter(fn (UploadSession $session): bool => (bool) $this->lock($session)
                ->get(fn (): bool => $this->discard($session)))
            ->count();
    }

    /**
     * @param resource $content
     * @return int number of bytes written
     */
    private function write(UploadSession $session, int $offset, $content): int
    {
        $disk = $this->disk();
        $disk->makeDirectory(dirname($session->partPath()));
        $target = fopen($disk->path($session->partPath()), 'cb');
        // bytes behind the offset belong to a part that was never confirmed
        ftruncate($target, $offset);
        fseek($target, $offset);
        $rest = $session->total_bytes - $offset;
        $written = (int) stream_copy_to_stream($content, $target, $rest + 1);
        fclose($target);

        if ($written > $rest) {
            throw new UploadRefusedException(UploadFailureEnum::TooLong);
        }

        return $written;
    }

    private function finish(UploadSession $session): Video
    {
        $path = $this->disk()->path($session->partPath());
        $file = new UploadedFile($path, $session->original_name, test: true);

        $failure = match (true) {
            !in_array($file->getMimeType(), VideoUploadLimit::MIME_TYPES, true) => UploadFailureEnum::NoVideo,
            $session->hash !== null && hash_file('sha256', $path) !== $session->hash => UploadFailureEnum::WrongContent,
            default => null,
        };
        if ($failure !== null) {
            $this->discard($session);

            throw new UploadRefusedException($failure);
        }

        $video = $this->uploadVideo->handle($file, $session->start_sec, $session->end_sec, $session->user);
        $this->disk()->delete($session->partPath());

        return $video;
    }

    private function discard(UploadSession $session): bool
    {
        $this->disk()->delete($session->partPath());

        return (bool) $session->delete();
    }

    private function lock(UploadSession $session): Lock
    {
        return Cache::lock('upload-session:' . $session->getKey(), self::LOCK_SECONDS);
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk('local');
    }
}
