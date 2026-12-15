<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Orders = 'orders';
    case Events = 'events';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Orders => 'Orders manager',
            self::Events => 'Events manager',
        };
    }
}
