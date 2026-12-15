<?php

namespace App\Enums;

enum FulfilmentStatus: string
{
    case Unfulfilled = 'unfulfilled';
    case Ready = 'ready';
    case Dispatched = 'dispatched';
    case Collected = 'collected';
    case Delivered = 'delivered';

    public function label(): string
    {
        return match ($this) {
            self::Unfulfilled => 'Unfulfilled',
            self::Ready => 'Ready',
            self::Dispatched => 'Dispatched',
            self::Collected => 'Collected',
            self::Delivered => 'Delivered',
        };
    }
}
