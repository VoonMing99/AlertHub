<?php

namespace App\Pipelines\Webhooks;

class PipelineState
{
    /**
     * Continue normal pipeline execution.
     */
    public const CONTINUE = 'CONTINUE';

    /**
     * Stop the pipeline immediately.
     */
    public const QUIT = 'QUIT';
    
    /**
     * Skip intermediate handlers and jump directly to dispatch stage.
     */
    public const SKIP_TO_DISPATCH = 'SKIP_TO_DISPATCH';
}