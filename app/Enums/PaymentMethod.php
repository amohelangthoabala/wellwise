<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Eft = 'eft';
    case Mpesa = 'mpesa';
    case Ecocash = 'ecocash';
    case Card = 'card';
    /** Paid online through MoPay when MoPay does not say which method the customer used. */
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::Eft => 'EFT',
            self::Mpesa => 'M-Pesa',
            self::Ecocash => 'EcoCash',
            self::Card => 'Card',
            self::Online => 'Online',
        };
    }
}
