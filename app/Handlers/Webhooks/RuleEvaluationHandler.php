<?php

namespace App\Handlers\Webhooks;

use Closure;
use App\Pipelines\Webhooks\PipelineState;

use Illuminate\Support\Facades\Log;

class RuleEvaluationHandler extends Handler
{
    /**
     * Handle the webhook context and attach matched alert rules.
     *
     * @param  array    $context  The webhook context containing payload and metadata
     * @param  Closure  $next     The next handler in the pipeline
     * @return mixed              The result of the next handler or early termination
     */
    public function handle(array $context, Closure $next)
    {
        $payload = $context['payload'];

        $rules = $context['project']
            ->alertRules()
            ->Where('project_id', $context['project']->id)
            ->where('is_active', true)
            ->where('source_type', $payload['source'] ?? null)
            ->where('event_type', $payload['event_type'] ?? null)
            ->get()
            ->filter(function ($rule) use ($payload) {
                return $this->conditionsMatch(
                    $rule->conditions ?? [],
                    $payload
                );
            })
            ->values();

        if ($rules->isEmpty()) {
            Log::warning('No matching rules, quitting pipeline');
            return $next($context, PipelineState::QUIT);
        }

        $context['rules'] = $rules;

        return $next($context);
    }

    /**
     * Determine whether a rule's conditions match the webhook payload.
     *
     * Conditions may be provided as an array, JSON string, or null. Each condition
     * key is resolved from the payload using Laravel's data_get() helper, allowing
     * nested paths such as "data.amount" or "user.email".
     *
     * @param  array|string|null  $conditions  Rule conditions to evaluate
     * @param  array              $payload     Incoming webhook payload
     * @return bool                           True when all conditions match
     */
    private function conditionsMatch(array|string|null $conditions, array $payload): bool
    {
        if (is_string($conditions)) {
            $conditions = json_decode($conditions, true) ?? [];
        }

        foreach ($conditions as $key => $expectedValue) {
            $actualValue = data_get($payload, $key);

            if (is_array($expectedValue)) {
                foreach ($expectedValue as $operator => $value) {
                    if (! $this->compare($actualValue, $operator, $value)) {
                        return false;
                    }
                }

                continue;
            }

            if ($actualValue != $expectedValue) {
                return false;
            }
        }

        return true;
    }

    /**
     * Compare an actual payload value against an expected value using an operator.
     *
     * Supported operators:
     * - gt: greater than
     * - gte: greater than or equal
     * - lt: less than
     * - lte: less than or equal
     * - eq: equal
     * - neq: not equal
     *
     * @param  mixed   $actualValue    Value extracted from the webhook payload
     * @param  string  $operator       Comparison operator
     * @param  mixed   $expectedValue  Expected condition value
     * @return bool                    True when the comparison passes
     */
    private function compare(mixed $actualValue, string $operator, mixed $expectedValue): bool
    {
        return match ($operator) {
            'gt' => $actualValue > $expectedValue,
            'gte' => $actualValue >= $expectedValue,
            'lt' => $actualValue < $expectedValue,
            'lte' => $actualValue <= $expectedValue,
            'eq' => $actualValue == $expectedValue,
            'neq' => $actualValue != $expectedValue,
            default => false,
        };
    }
}