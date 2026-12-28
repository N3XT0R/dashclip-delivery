<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Support\VideoUploadLimit;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Opens a resumable upload. The tus protocol sends everything in headers: `Upload-Length` and
 * `Upload-Metadata`, a comma separated list of keys with Base64 values.
 */
class StoreUploadRequest extends FormRequest
{
    private const array KEYS = ['filename', 'sha256', 'start_sec', 'end_sec'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'length' => ['required', 'integer', 'min:1', 'max:' . VideoUploadLimit::bytes()],
            'filename' => ['required', 'string', 'max:255', 'regex:/\.(mp4|mov|mkv)$/i'],
            'sha256' => ['nullable', 'string', 'regex:/^[0-9a-f]{64}$/'],
            'start_sec' => ['required', 'integer', 'min:0'],
            'end_sec' => ['required', 'integer', 'gt:start_sec'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $values = array_fill_keys(self::KEYS, null);
        foreach (explode(',', (string) $this->header('Upload-Metadata')) as $pair) {
            [$key, $value] = [...explode(' ', trim($pair), 2), ''];
            if (in_array($key, self::KEYS, true)) {
                $values[$key] = mb_scrub((string) base64_decode($value, true));
            }
        }

        $this->replace([
            ...$values,
            'sha256' => $values['sha256'] === null ? null : strtolower($values['sha256']),
            'length' => $this->header('Upload-Length'),
        ]);
    }
}
