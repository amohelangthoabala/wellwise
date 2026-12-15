<?php

namespace App\Console\Commands;

use App\Support\MoPay\OnlinePayments;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:check-pending')]
#[Description('Ask MoPay about online payments that were started but not yet confirmed')]
class CheckOnlinePayments extends Command
{
    public function handle(OnlinePayments $payments): int
    {
        if (! OnlinePayments::enabled()) {
            return self::SUCCESS;
        }

        $this->info("Confirmed {$payments->checkOpen()} online payment(s).");

        return self::SUCCESS;
    }
}
