<?php

namespace App\Handlers\Webhooks;

use Closure;

abstract class Handler
{
    /**
     * Process the incoming webhook context.
     *
     * @param  array    $context  The current pipeline context (e.g. payload, metadata)
     * @param  Closure  $next     The next handler in the pipeline
     * @return mixed              The result of the next handler or early termination
     */
    abstract public function handle(array $context, Closure $next);
}