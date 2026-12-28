<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Knows where data exports are stored, how long they are offered and how they are linked.
 */
final class AccountExportFileService
{
    public const int LIFETIME_HOURS = 48;

    private const string DIRECTORY = 'account-exports';

    /** Reserve a new, unguessable file name for the user. */
    public function newFile(): string
    {
        return Str::uuid() . '.zip';
    }

    public function absolutePath(User $user, string $file): string
    {
        $this->disk()->makeDirectory($this->directory($user));

        return $this->disk()->path($this->directory($user) . '/' . $file);
    }

    /** Whether the file still exists and belongs to the user. */
    public function exists(User $user, string $file): bool
    {
        return $this->disk()->exists($this->directory($user) . '/' . $file);
    }

    public function url(User $user, string $file): string
    {
        return URL::temporarySignedRoute(
            'account.export.download',
            now()->addHours(self::LIFETIME_HOURS),
            ['user' => $user->getKey(), 'file' => $file],
        );
    }

    public function deleteAllOf(User $user): void
    {
        $this->disk()->deleteDirectory($this->directory($user));
    }

    /** @return int number of removed files */
    public function deleteExpired(): int
    {
        $limit = now()->subHours(self::LIFETIME_HOURS)->getTimestamp();
        $expired = array_filter(
            $this->disk()->allFiles(self::DIRECTORY),
            fn (string $path): bool => $this->disk()->lastModified($path) <= $limit,
        );
        $this->disk()->delete($expired);

        return count($expired);
    }

    private function directory(User $user): string
    {
        return self::DIRECTORY . '/' . $user->getKey();
    }

    private function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
