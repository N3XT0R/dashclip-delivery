<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Support\VideoUploadLimit;
use Illuminate\Foundation\Http\FormRequest;

class StoreVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimetypes:' . implode(',', VideoUploadLimit::MIME_TYPES),
                // The ~2GB limit is intentional for video delivery; sourced from the shared
                // Livewire upload rule (single source of truth) and covered by a 422 test.
                VideoUploadLimit::rule(), // NOSONAR (S5693): reviewed, limit is intentional
            ],
            'clip' => ['required', 'array'],
            'clip.start_sec' => ['required', 'integer', 'min:0'],
            'clip.end_sec' => ['required', 'integer', 'gt:clip.start_sec'],
        ];
    }
}
