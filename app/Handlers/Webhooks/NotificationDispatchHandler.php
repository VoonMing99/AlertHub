<?php

namespace App\Handlers\Webhooks;

use Closure;
use App\Pipelines\Webhooks\PipelineState;
use App\Models\Notification;
use App\Events\NotificationCreated;
use App\Jobs\SendNotification;
use App\AlertMetrics\MetricsAggregator;

use Illuminate\Support\Facades\Log;

class NotificationDispatchHandler extends Handler
{
    public function __construct(
        protected MetricsAggregator $metricsAggregator
    ) {}

    /**
     * Handle the webhook context and dispatch notifications.
     *
     * @param  array    $context  The webhook context containing payload and metadata
     * @param  Closure  $next     The next handler in the pipeline
     * @return mixed              The result of the next handler or early termination
     */
    public function handle(array $context, Closure $next)
    {
        $notifications = [];

        foreach ($context['rules'] as $rule) {

            $notification = Notification::create([
                'project_id' => $context['project']->id,
                'subscriber_id' => $context['subscriber']->id ?? null,
                'alert_rule_id' => $rule->id ?? null,

                // 👇 use rule config if available
                'channel' => $rule->channel ?? 'webhook',
                'subject' => $rule->subject ?: 'Alert matched',
                'body' => $rule->body ?: 'A new event matched your rule',

                'payload' => json_encode($context['payload']),
                'status' => 'pending',
            ]);

            $this->metricsAggregator->recordAlert($context['project']->id, $notification->id);

            Log::info('Notification created', [
                'notification_id' => $notification->id,
                'rule_id' => $rule->id,
            ]);

            // Fire Event (sync)
            event(new NotificationCreated($notification));

            // Queue async delivery
            if (in_array($rule->action, ['notify', 'escalate'], true)) {
                SendNotification::dispatch($notification);
            }

            $notifications[] = $notification;
        }

        $context['notifications'] = $notifications;

        return $next($context, PipelineState::QUIT);
    }
}