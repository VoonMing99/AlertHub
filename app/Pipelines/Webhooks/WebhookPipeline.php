<?php

namespace App\Pipelines\Webhooks;

class WebhookPipeline
{
    /**
     * @param  array<int, class-string>  $handlers  Ordered list of handler class names
     */
    public function __construct(
        protected array $handlers
    ) {}

    /**
     * Start processing a webhook event.
     *
     * @param  mixed  $project  The project receiving the webhook
     * @param  mixed  $source   The webhook source configuration
     * @param  array  $payload  The incoming webhook payload
     * @return array            Final pipeline context
     */
    public function process($project, $source, $payload)
    {
        $context = [
            'project' => $project,
            'source' => $source,
            'payload' => $payload,
            'subscriber' => null,
            'rules' => [],
        ];

        return $this->run(0, $context);
    }

    /**
     * Run a handler at the given pipeline index.
     *
     * @param  int    $index    Current handler index
     * @param  array  $context  Current pipeline context
     * @return array            Final or updated pipeline context
     */
    private function run(int $index, array $context)
    {
        if (!isset($this->handlers[$index])) {
            return $context;
        }

        $handler = app($this->handlers[$index]);

        return $handler->handle($context, function ($ctx, $state = null) use ($index) {

            $state = $state ?? PipelineState::CONTINUE;

            return match ($state) {
                PipelineState::QUIT => $ctx,

                PipelineState::SKIP_TO_DISPATCH =>
                    $this->skipToDispatch($ctx),

                default =>
                    $this->run($index + 1, $ctx),
            };
        });
    }

    /**
     * Skip remaining handlers and execute the final dispatch handler directly.
     *
     * @param  array  $context  Current pipeline context
     * @return array            Final context after dispatch handler
     */
    private function skipToDispatch(array $context)
    {
        $lastHandler = $this->handlers[array_key_last($this->handlers)];

        return app($lastHandler)->handle($context, fn ($ctx) => $ctx);
    }
}