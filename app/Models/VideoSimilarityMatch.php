<?php

declare(strict_types=1);

namespace App\Models;

use App\Enum\Video\VideoSimilarityStatusEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A newly ingested video that looks like an earlier one, waiting for an administrator's review.
 */
class VideoSimilarityMatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'video_id',
        'similar_video_id',
        'score',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'status' => VideoSimilarityStatusEnum::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class)->withTrashed();
    }

    public function similarVideo(): BelongsTo
    {
        return $this->belongsTo(Video::class, 'similar_video_id')->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
