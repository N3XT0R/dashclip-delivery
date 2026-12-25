<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\AssignmentDistributor;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use RuntimeException;

class AssignDistribute extends Command implements Isolatable
{
    public const int PARTIAL_FAILURE = 3;

    protected $signature = 'assign:distribute {--quota=}';
    protected $description = 'Distribute new and expired videos using channel weights and weekly quotas.';

    public function __construct(private AssignmentDistributor $distributor)
    {
        parent::__construct();
    }

    /**
     * Distinguish a failed distribution from one with offers that can still be sent.
     */
    public function handle(): int
    {
        try {
            $quota = $this->option('quota');
            $stats = $this->distributor->distribute($quota !== null ? (int)$quota : null);
            $this->info(
                "Assigned={$stats['assigned']}, skipped={$stats['skipped']}, deferred={$stats['deferred']}, "
                . "waiting={$stats['waiting']}, failed={$stats['failed']}"
            );
        } catch (RuntimeException $e) {
            $this->warn($e->getMessage());

            return self::FAILURE;
        }

        if ($stats['failed'] === 0) {
            return self::SUCCESS;
        }

        return $stats['assigned'] > 0 ? self::PARTIAL_FAILURE : self::FAILURE;
    }
}
