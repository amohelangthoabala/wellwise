<?php

namespace App\Console\Commands;

use App\Actions\Orders\ExpireOrder;
use App\Models\Order;
use App\Support\MoPay\OnlinePayments;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:release-expired')]
#[Description('Expire unpaid orders whose stock hold has run out and put the stock back')]
class ReleaseExpiredOrders extends Command
{
    public function handle(ExpireOrder $expire, OnlinePayments $online): int
    {
        $count = 0;

        Order::query()->reservationExpired()->each(function (Order $order) use ($expire, $online, &$count) {
            // Someone may have paid online and closed the page: ask MoPay before letting the order go.
            if (OnlinePayments::enabled() && $online->checkOpen($order, 0) > 0) {
                return;
            }

            $count += (int) $expire->handle($order);
        });

        $this->info("Released {$count} expired order(s).");

        return self::SUCCESS;
    }
}
