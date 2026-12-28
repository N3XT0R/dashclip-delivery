<?php

declare(strict_types=1);

namespace App\Exceptions\Help;

use RuntimeException;

/**
 * The texts of the help site could not be read; the existing copy stays in place.
 */
final class HelpSyncFailedException extends RuntimeException
{
}
