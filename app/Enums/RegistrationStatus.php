<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Applied = 'applied';
    case Waitlisted = 'waitlisted';
    case Approved = 'approved';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Applied => 'Applied',
            self::Waitlisted => 'Waitlisted',
            self::Approved => 'Approved',
            self::Declined => 'Declined',
            self::Cancelled => 'Cancelled',
        };
    }
}
