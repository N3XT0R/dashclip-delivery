<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The one resubmission of a video whose distribution had ended. It keeps the video in the
 * distribution pool until the first new offer is made.
 */
class VideoResubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'video_id',
        'user_id',
        'finished_at',
        'offered_at',
    ];

    protected function casts(): array
    {
        return [
            'finished_at' => 'datetime',
            'offered_at' => 'datetime',
        ];
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
