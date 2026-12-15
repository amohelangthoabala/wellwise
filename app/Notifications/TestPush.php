<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/** Lets staff check notifications reach their device. */
class TestPush extends Notification
{
    /** @return list<class-string> */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title('WellWise notifications are on')
            ->body('New emails will show up here.')
            ->icon('/apple-touch-icon.png')
            ->data(['url' => route('admin.inbox.index', [], false)]);
    }
}
