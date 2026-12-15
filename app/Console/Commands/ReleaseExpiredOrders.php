<?php

namespace App\Console\Commands;

use App\Actions\Orders\ExpireOrder;
use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:release-expired')]
#[Description('Expire unpaid orders whose stock hold has run out and put the stock back')]
class ReleaseExpiredOrders extends Command
{
    public function handle(ExpireOrder $expire): int
    {
        $count = 0;

        Order::query()->reservationExpired()->each(function (Order $order) use ($expire, &$count) {
            $count += (int) $expire->handle($order);
        });

        $this->info("Released {$count} expired order(s).");

        return self::SUCCESS;
    }
}
