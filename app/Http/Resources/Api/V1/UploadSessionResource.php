<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\UploadSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UploadSession
 */
class UploadSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'original_name' => $this->original_name,
            'length' => $this->total_bytes,
            'offset' => $this->received_bytes,
            'video_id' => $this->video_id,
            'expires_at' => $this->expires_at->toIso8601String(),
        ];
    }
}
