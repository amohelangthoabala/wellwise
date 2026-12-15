<?php

namespace App\Notifications;

use App\Models\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/** A push notification on each device where staff turned notifications on. */
class NewInboxEmail extends Notification
{
    public function __construct(public MailMessage $message) {}

    /** @return list<class-string> */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $from = $this->message->from_name ?: $this->message->from_email;

        return (new WebPushMessage)
            ->title("Email from {$from}")
            ->body(Str::limit($this->message->subject, 120))
            ->icon('/apple-touch-icon.png')
            ->badge('/apple-touch-icon.png')
            ->tag("thread-{$this->message->mail_thread_id}")
            ->renotify()
            ->data(['url' => route('admin.inbox.show', $this->message->mail_thread_id, false)]);
    }
}
