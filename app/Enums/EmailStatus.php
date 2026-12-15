<?php

namespace App\Enums;

/**
 * Queued and failed are set by the site. Sent means Resend (or the mail server) accepted it;
 * delivered, bounced and complained come back from Resend's delivery reports.
 */
enum EmailStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Bounced = 'bounced';
    case Complained = 'complained';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Queued',
            self::Sent => 'Sent',
            self::Delivered => 'Delivered',
            self::Bounced => 'Bounced',
            self::Complained => 'Marked as spam',
            self::Failed => 'Failed',
        };
    }
}
