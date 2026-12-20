<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Clip;

class PathBuilderService
{
    /**
     * Get the video path by its hash and extension.
     * @param  string  $hash
     * @param  string  $ext
     * @return string
     */
    public function forVideo(string $hash, string $ext): string
    {
        $sub = substr($hash, 0, 2).'/'.substr($hash, 2, 2);
        return sprintf('videos/%s/%s%s', $sub, $hash, $ext !== '' ? ".{$ext}" : '');
    }

    /**
     * Get the preview path by clip data.
     * @param  Clip  $clip
     * @return string
     */
    public function forPreviewByClip(Clip $clip): string
    {
        $hash = hash('sha256', (string)$clip->getKey());
        $sub = substr($hash, 0, 2).'/'.substr($hash, 2, 2);
        $ext = strtolower($clip->video->ext);

        return sprintf('%s/%s.'.$ext, $sub, $hash);
    }

    /**
     * Build a path for Dropbox storage.
     * @param  string  $basePath
     * @param  string  $relativePath
     * @return string
     */
    public function forDropbox(string $basePath, string $relativePath): string
    {
        return $this->join($basePath, $relativePath);
    }

    /**
     * Join multiple path parts into a single path.
     * @param  string  ...$parts
     * @return string
     */
    public function join(string ...$parts): string
    {
        return '/'.trim(implode('/', array_filter($parts)), '/');
    }
}
