<?php

namespace App\Enums;

enum ConsentType: string
{
    case Privacy = 'privacy';
    case Marketing = 'marketing';
    case Guardian = 'guardian';

    public function label(): string
    {
        return match ($this) {
            self::Privacy => 'Privacy policy',
            self::Marketing => 'Marketing emails',
            self::Guardian => 'Guardian consent',
        };
    }
}
