<?php

namespace App\Enums;

/** MoPay's session states, in lower case. */
enum PaymentSessionStatus: string
{
    case Created = 'created';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Reversed = 'reversed';

    /** Still waiting for the customer or the network. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Created, self::Processing], true);
    }
}
