<?php

declare(strict_types=1);

namespace App\Exceptions\Distribution;

/**
 * Thrown when a simulation is requested while a real distribution is running.
 */
final class DistributionAlreadyRunningException extends DistributionException
{
}
