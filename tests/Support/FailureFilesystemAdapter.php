<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Delegates to a real local filesystem, failing only the selected I/O boundary. */
final class FailureFilesystemAdapter extends FilesystemAdapter
{
    public ?Closure $beforeRead = null;

    public function __construct(FilesystemAdapter $filesystem, private ?string $failure = null)
    {
        parent::__construct($filesystem->getDriver(), $filesystem->getAdapter(), $filesystem->getConfig());
    }

    /** Register real temporary-disk construction without changing production configuration. */
    public static function register(): void
    {
        Storage::extend(
            'failure-io',
            static fn (
                $app,
                array $config
            ) => $app->makeWith(
                FailureFilesystemAdapter::class,
                [
            'filesystem' => Storage::createLocalDriver($config), 'failure' => $config['failure'] ?? null,
        ]
            )
        );
    }

    /** Return the real stream except when testing an unreadable source or a build interleaving. */
    public function readStream($path)
    {
        if ($this->beforeRead !== null) {
            $callback = $this->beforeRead;
            $this->beforeRead = null;
            $callback();
        }

        return $this->failure === 'read' ? false : parent::readStream($path);
    }

    /** Preserve real writes except for rejection or a deliberately incomplete transfer. */
    public function writeStream($path, $resource, array $options = [])
    {
        if ($this->failure === 'write') {
            return false;
        }
        $written = parent::writeStream($path, $resource, $options);
        if ($this->failure === 'truncate') {
            parent::put($path, 'x');
        }

        return $written;
    }

    /** Exercise publication refusal without replacing archive construction. */
    public function put($path, $contents, $options = [])
    {
        return $this->failure === 'publish' ? false : parent::put($path, $contents, $options);
    }

    /** Keep real stored files intact when deletion is rejected or the storage transport fails. */
    public function delete($paths)
    {
        if ($this->failure === 'delete-throw') {
            throw new RuntimeException('The storage transport failed during deletion.');
        }

        return $this->failure === 'delete' ? false : parent::delete($paths);
    }
}
