<?php

declare(strict_types=1);

namespace App\Enum\Ingest;

enum IngestStepEnum: string
{
    case ValidateInputFile = 'validate_input_file';

    case LookupAndUpdateVideoHash = 'lookup_and_update_video_hash';
    case DetectSimilarVideos = 'detect_similar_videos';
    case GeneratePreviewForVideoClips = 'generate_preview_for_clips';
    case UploadVideoToDropbox = 'upload_video_to_dropbox';

    public static function order(): array
    {
        return [
            self::ValidateInputFile,
            self::LookupAndUpdateVideoHash,
            self::DetectSimilarVideos,
            self::GeneratePreviewForVideoClips,
            self::UploadVideoToDropbox,
        ];
    }
}
