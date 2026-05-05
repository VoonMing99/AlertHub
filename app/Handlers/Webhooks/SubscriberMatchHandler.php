<?php

namespace App\Handlers\Webhooks;

use Closure;
use App\Pipelines\Webhooks\PipelineState;
use App\AlertMetrics\SubscriberResolver;

use Illuminate\Support\Facades\Log;

class SubscriberMatchHandler extends Handler
{
    public function __construct(
        protected SubscriberResolver $resolver
    ) {}

    /**
     * Handle the webhook context and attach the resolved subscriber.
     *
     * @param  array    $context  The webhook context containing payload and metadata
     * @param  Closure  $next     The next handler in the pipeline
     * @return mixed              The result of the next handler or early termination
     */
    public function handle(array $context, Closure $next)
    {
        $subscriber = $this->resolver->resolve(
            $context['project']->id,
            $context['payload']
        );

        if (! $subscriber) {
            Log::warning('Subscriber match failed', [
                'project_id' => $context['project']->id,
            ]);
            
            return $next($context, PipelineState::QUIT);
        }

        $context['subscriber'] = $subscriber;

        return $next($context);
    }
}