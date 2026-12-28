<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Application\Video\AssignWebDavUploaderUseCase;
use App\DTO\FileInfoDto;
use App\Events\Video\VideoQueuedForIngest;
use App\Models\User;
use App\Models\Video;
use App\Notifications\WebDavUploadRejectedNotification;
use App\Services\Contracts\UnzipServiceInterface;
use App\Services\CsvService;
use App\Services\InfoCsvValidationService;
use App\Services\VideoService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

final class ProcessWebDavZipJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly int|string|null $userId,
    ) {
    }

    /**
     * Extract the uploaded ZIP archive, queue each extracted video file for ingest,
     * and import any accompanying CSV metadata file (same format as info.csv). The metadata only
     * reaches the videos of this upload folder, never a stored video that has the same name.
     *
     * An archive whose CSV cannot be imported completely is rejected before extraction:
     * it is deleted and the uploader is told what is wrong.
     *
     * Every video is assigned to a submitter right away: the account named in the CSV, otherwise the
     * uploader. The archive is gone once it was extracted, so a retry carries on with the files that
     * the failed attempt left in the folder.
     *
     * @param UnzipServiceInterface $unzip
     * @param VideoService $videoService
     * @param CsvService $csvService
     * @param InfoCsvValidationService $csvValidation
     * @param AssignWebDavUploaderUseCase $assignUploader
     */
    public function handle(
        UnzipServiceInterface $unzip,
        VideoService $videoService,
        CsvService $csvService,
        InfoCsvValidationService $csvValidation,
        AssignWebDavUploaderUseCase $assignUploader,
    ): void {
        $storage = Storage::disk($this->disk);
        $absoluteZip = $storage->path($this->path);
        $absoluteDir = dirname($absoluteZip);

        $alreadyExtracted = $this->attempts() > 1 && !$storage->exists($this->path);

        if (!$alreadyExtracted && $this->rejectsInvalidCsv($unzip, $csvValidation, $storage, $absoluteZip)) {
            return;
        }

        if (!$alreadyExtracted && !$unzip->extractSingle($absoluteZip, $absoluteDir)) {
            Log::warning('WebDAV ZIP extraction failed', ['path' => $this->path, 'disk' => $this->disk]);
            $this->fail();
            return;
        }

        $user = $this->userId ? User::find($this->userId) : null;
        $userDir = dirname($this->path);

        $expectedCount = 0;
        $processedCount = 0;
        $uploadedVideos = collect();
        $newVideos = [];

        foreach ($storage->files($userDir) as $relativePath) {
            if (str_ends_with(strtolower($relativePath), '.zip')) {
                continue;
            }

            if (preg_match('/\.(csv|txt)$/i', basename($relativePath))) {
                continue;
            }

            $expectedCount++;
            $fileInfo = FileInfoDto::fromPath($relativePath);
            $video = $videoService->createVideoBydDiskAndFileInfoDto($this->disk, $storage, $fileInfo);
            $processedCount++;
            $uploadedVideos->push($video);

            if ($video->wasRecentlyCreated) {
                $newVideos[] = $video;
            }
        }

        $csvService->importCsvForDisk($storage, $userDir, deleteAfterSuccess: true, videos: $uploadedVideos);

        if ($user !== null) {
            $uploadedVideos->each(static fn (Video $video) => $assignUploader->handle($video, $user));
        }

        foreach ($newVideos as $video) {
            VideoQueuedForIngest::dispatch($video, $user);
        }

        if ($processedCount === $expectedCount) {
            $storage->delete($this->path);
        }
    }

    /**
     * Validate the CSV files inside the archive and reject the archive when any of them is invalid.
     *
     * @param UnzipServiceInterface $unzip
     * @param InfoCsvValidationService $csvValidation
     * @param Filesystem $storage disk holding the upload folder
     * @param string $absoluteZip absolute path of the uploaded archive
     * @return bool true when the archive was rejected
     */
    private function rejectsInvalidCsv(
        UnzipServiceInterface $unzip,
        InfoCsvValidationService $csvValidation,
        Filesystem $storage,
        string $absoluteZip,
    ): bool {
        $existingFileNames = array_map('basename', $storage->files(dirname($this->path)));
        $problems = $csvValidation->validateArchive($unzip->readTopLevelContents($absoluteZip), $existingFileNames);

        if ($problems === []) {
            return false;
        }

        $storage->delete($this->path);
        Log::info('WebDAV ZIP rejected because of an invalid CSV', [
            'path' => $this->path,
            'disk' => $this->disk,
            'problems' => count($problems),
        ]);

        $user = $this->userId ? User::find($this->userId) : null;
        $user?->notify(new WebDavUploadRejectedNotification(basename($this->path), $problems));

        return true;
    }
}
