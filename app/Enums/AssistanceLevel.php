<?php

namespace App\Enums;

enum AssistanceLevel: string
{
    case None = 'none';
    case Partial = 'partial';
    case Full = 'full';

    public function label(): string
    {
        return match ($this) {
            self::None => 'None',
            self::Partial => 'Partial',
            self::Full => 'Full',
        };
    }
}
