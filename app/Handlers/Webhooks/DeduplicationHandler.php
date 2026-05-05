<?php

namespace App\Handlers\Webhooks;

use Closure;
use Illuminate\Support\Facades\Cache;
use App\Pipelines\Webhooks\PipelineState;

class DeduplicationHandler extends Handler
{
    /**
     * Handle the incoming webhook context and prevent duplicate processing.
     *
     * @param  array    $context  The webhook context containing payload and metadata
     * @param  Closure  $next     The next handler in the pipeline
     * @return mixed              The result of the next handler or early termination
     */
    public function handle(array $context, Closure $next)
    {
        $hash = hash('sha256', json_encode($context['payload']));

        $key = "webhook:dedupe:{$hash}";

        $wasAdded = Cache::add($key, true, now()->addMinutes(5));

        if (! $wasAdded) {
            return $next($context, PipelineState::QUIT);
        }

        return $next($context);
    }
}