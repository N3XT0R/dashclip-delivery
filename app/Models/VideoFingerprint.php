<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Perceptual hashes of sampled frames of a video, used to find re-encoded or trimmed copies.
 *
 * @property list<string> $frames
 */
class VideoFingerprint extends Model
{
    use HasFactory;

    protected $fillable = [
        'video_id',
        'frames',
        'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'frames' => 'array',
            'duration_ms' => 'integer',
        ];
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }
}
