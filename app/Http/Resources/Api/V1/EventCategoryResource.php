<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\EventCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EventCategory
 */
class EventCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name_de' => $this->name_de,
            'name_en' => $this->name_en,
        ];
    }
}
