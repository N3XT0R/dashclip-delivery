<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class DistributionScheduleService
{
    public const int WEEKDAY = CarbonInterface::MONDAY;
    public const string TIME = '08:00';

    /**
     * Return the next regular distribution run in the application's scheduling timezone.
     */
    public function nextRun(): CarbonImmutable
    {
        $now = CarbonImmutable::now();
        $run = $now->startOfWeek(self::WEEKDAY)->setTimeFromTimeString(self::TIME);

        return $run->isAfter($now) ? $run : $run->addWeek();
    }
}
