<?php

namespace App\Console\Commands;

use App\Services\ColdEmail\ColdEmailService;
use Illuminate\Console\Command;

/**
 * Sends one batch of cold emails. Scheduled every 5 minutes in routes/console.php;
 * does nothing while the admin has the sender switched off.
 */
class SendColdEmails extends Command
{
    protected $signature = 'cold-email:send';

    protected $description = 'Send the next batch of account emails to imported cold email recipients';

    public function handle(ColdEmailService $service): int
    {
        $result = $service->sendBatch();

        if (!$result['enabled']) {
            $this->info('Cold email sending is switched off.');
            return self::SUCCESS;
        }

        $this->info("Cold email: {$result['sent']} sent, {$result['failed']} failed.");

        return self::SUCCESS;
    }
}
