<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UploadSessionFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A file that arrives in several parts through the API and can be continued after a dropped connection.
 */
class UploadSession extends Model
{
    /** @use HasFactory<UploadSessionFactory> */
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'user_id',
        'video_id',
        'original_name',
        'hash',
        'total_bytes',
        'received_bytes',
        'start_sec',
        'end_sec',
        'expires_at',
    ];

    protected $attributes = ['received_bytes' => 0];

    protected $casts = [
        'total_bytes' => 'integer',
        'received_bytes' => 'integer',
        'start_sec' => 'integer',
        'end_sec' => 'integer',
        'expires_at' => 'datetime',
    ];

    /**
     * Only the public id is a UUID, the primary key stays numeric.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Video, $this>
     */
    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function isComplete(): bool
    {
        return $this->received_bytes === $this->total_bytes;
    }

    /**
     * Path of the unfinished file on the local disk.
     */
    public function partPath(): string
    {
        return 'api-uploads/' . $this->uuid . '.part';
    }
}
