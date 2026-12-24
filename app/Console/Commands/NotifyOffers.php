<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Constants\Config\DefaultConfigEntry;
use App\Facades\Cfg;
use App\Models\Batch;
use App\Services\OfferNotifier;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use RuntimeException;

class NotifyOffers extends Command implements Isolatable
{
    protected $signature = 'notify:offers {--ttl-days=} {--assign-batch=}';
    protected $description = 'Sends an offer link per channel (overview + ZIP).';

    public function __construct(private OfferNotifier $notifier)
    {
        parent::__construct();
    }

    protected function configureUsingFluentDefinition(): void
    {
        parent::configureUsingFluentDefinition();
        $option = $this->getDefinition()->getOption('ttl-days');
        $option->setDefault(Cfg::get(DefaultConfigEntry::EXPIRE_AFTER_DAYS, 'default', 6, true));
    }

    public function handle(): int
    {
        $exitCode = self::SUCCESS;
        $ttlDays = (int)$this->option('ttl-days');
        $assignBatchId = (int)$this->option('assign-batch');
        $assignBatch = $assignBatchId > 0 ? Batch::query()->whereKey($assignBatchId)->firstOrFail() : null;

        try {
            $result = $this->notifier->notify($ttlDays, $assignBatch);
            if ($result['sent'] === 0) {
                $this->info('no channels with new offers.');
            } else {
                $this->info("Offer emails queued: {$result['sent']} (Assign-Batch #{$result['batchId']})");
            }
        } catch (RuntimeException $e) {
            $this->warn($e->getMessage());
            $exitCode = self::FAILURE;
        }
        return $exitCode;
    }
}
