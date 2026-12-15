<?php

namespace App\Enums;

enum StockReason: string
{
    case Reserve = 'reserve';
    case Release = 'release';
    case Restock = 'restock';
    case Adjust = 'adjust';

    public function label(): string
    {
        return match ($this) {
            self::Reserve => 'Reserved for order',
            self::Release => 'Released from order',
            self::Restock => 'Restock',
            self::Adjust => 'Manual adjustment',
        };
    }
}
