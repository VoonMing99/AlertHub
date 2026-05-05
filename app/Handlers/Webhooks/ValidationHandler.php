<?php

namespace App\Handlers\Webhooks;

use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Pipelines\Webhooks\PipelineState;

class ValidationHandler extends Handler
{
    /**
     * Handle the webhook context and validate payload structure.
     *
     * @param  array    $context  The webhook context containing payload and metadata
     * @param  Closure  $next     The next handler in the pipeline
     * @return mixed              The result of the next handler or early termination
     */
    public function handle(array $context, Closure $next)
    {
        $payload = $context['payload'] ?? [];

        $rules = $this->rulesFor($payload['source'] ?? null);

        $validator = Validator::make($payload, $rules);

        if ($validator->fails()) {
            Log::warning('Validation failed: invalid webhook payload', [
                'source' => $payload['source'] ?? null,
                'event_type' => $payload['event_type'] ?? null,
                'errors' => $validator->errors()->toArray(),
            ]);

            return $next($context, PipelineState::QUIT);
        }

        return $next($context);
    }

    /**
     * Get validation rules based on webhook source.
     *
     * Defines base validation rules and extends them depending on the
     * source type (e.g. GitHub, Stripe, Monitoring).
     *
     * @param  string|null  $source  The webhook source identifier
     * @return array                Validation rules for the payload
     */
    private function rulesFor(?string $source): array
    {
        $base = [
            'source' => ['required', 'string', 'in:github,stripe,monitoring,custom'],
            'event_type' => ['required', 'string'],
            'payload' => ['required', 'array'],
        ];

        return match ($source) {
            'github' => array_merge($base, [
                'payload.sender.login' => ['required', 'string'],
            ]),

            'stripe' => array_merge($base, [
                'payload.id' => ['required', 'string'],
            ]),

            'monitoring' => array_merge($base, [
                'payload.contact.external_id' => ['required', 'string'],
            ]),

            'custom' => $base,

            default => $base,
        };
    }
}