<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\OfferExpiryReminderService;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;

class RemindExpiringOffersCommand extends Command implements Isolatable
{
    protected $signature = 'notify:expiring-offers';
    protected $description = 'Reminds channels of offers that end soon, at most once a day.';

    public function handle(OfferExpiryReminderService $service): int
    {
        $this->info("Channels reminded: {$service->remind()}");

        return self::SUCCESS;
    }
}
