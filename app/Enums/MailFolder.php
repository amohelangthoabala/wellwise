<?php

namespace App\Enums;

enum MailFolder: string
{
    case Inbox = 'inbox';
    case Archived = 'archived';
    case Spam = 'spam';

    public function label(): string
    {
        return match ($this) {
            self::Inbox => 'Inbox',
            self::Archived => 'Archived',
            self::Spam => 'Spam',
        };
    }
}
