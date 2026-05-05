<?php

namespace App\Listeners;

use App\Events\NotificationCreated;
use App\Models\Notification;

class CheckEscalation
{
    /**
     * Handle the NotificationCreated event.
     *
     * @param  NotificationCreated  $event  The event containing the created notification
     * @return void
     */
    public function handle(NotificationCreated $event)
    {
        $notification = $event->notification;

        // Do not escalate digest-only notifications.
        // They must stay pending so DigestScheduler can pick them up later.
        if ($notification->alertRule?->action === 'digest') {
            return;
        }

        $subscriber = $notification->subscriber;

        if (! $subscriber) {
            return;
        }

        // 1-hour window
        $window = now()->subHour(); 

        $count = Notification::where('subscriber_id', $subscriber->id)
            ->where('created_at', '>=', $window)
            ->count();

        if ($count > 5) {
            $notification->update([
                'status' => 'escalated',
            ]);
        }
    }
}
