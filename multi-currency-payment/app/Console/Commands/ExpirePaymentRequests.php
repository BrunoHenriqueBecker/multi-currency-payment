<?php

namespace App\Console\Commands;

use App\Models\PaymentRequest;
use Illuminate\Console\Command;

class ExpirePaymentRequests extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payments:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expire payment requests that have been pending for more than 48 hours';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $expiredCount = PaymentRequest::expiredCandidates()->update([
            'status' => 'expired',
        ]);

        $this->info("Expired {$expiredCount} payment request(s) that were pending for more than 48 hours.");

        return Command::SUCCESS;
    }
}
