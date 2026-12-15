<?php

namespace App\Support;

use App\Jobs\SendLoggedEmail;
use App\Mail\LoggedMail;
use App\Models\EmailLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Queues an email with a log row. Sending waits until any open database transaction commits,
 * so an email never goes out for an order that was rolled back.
 */
class Mailer
{
    public static function send(?string $to, LoggedMail $mailable, ?Model $related = null): ?EmailLog
    {
        if (blank($to)) {
            return null;
        }

        $log = EmailLog::query()->create([
            'recipient' => $to,
            'mailable' => class_basename($mailable),
            'subject' => mb_substr((string) $mailable->envelope()->subject, 0, 255),
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
        ]);

        SendLoggedEmail::dispatch($log, $mailable)->afterCommit();

        return $log;
    }
}
