<?php

namespace App\Enums;

enum EnquiryType: string
{
    case Contact = 'contact';
    case Bulk = 'bulk';
    case Partnership = 'partnership';
    case Volunteer = 'volunteer';

    public function label(): string
    {
        return match ($this) {
            self::Contact => 'Contact',
            self::Bulk => 'Bulk order',
            self::Partnership => 'Partnership',
            self::Volunteer => 'Volunteer',
        };
    }
}
