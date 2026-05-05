<?php

namespace App\Listeners;

use App\Events\NotificationCreated;

class UpdateSubscriberStats
{
    /**
     * Handle the NotificationCreated event.
     *
     * @param  NotificationCreated  $event  The event containing the created notification
     * @return void
     */
    public function handle(NotificationCreated $event)
    {
        $subscriber = $event->notification->subscriber;

        if (! $subscriber) {
            return;
        }

        $subscriber->increment('notification_count');

        $subscriber->update([
            'last_notified_at' => now(),
        ]);
    }
}
