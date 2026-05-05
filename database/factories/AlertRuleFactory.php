<?php

namespace Database\Factories;

use App\Models\AlertRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AlertRule>
 */
class AlertRuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement([
            'github',
            'stripe',
            'monitoring',
            'custom',
        ]);

        return [
            'name' => fake()->sentence(2),

            'source_type' => $type,

            'event_type' => match ($type) {
                'github' => 'push',
                'stripe' => 'payment_intent.payment_failed',
                'monitoring' => 'alert.triggered',
                'custom' => 'custom.event',
            },

            'conditions' => match ($type) {
                'github' => [
                    'payload.ref' => 'refs/heads/main',
                ],
                'stripe' => [
                    'payload.amount' => [
                        'gte' => 10,
                    ],
                ],
                'monitoring' => [
                    'payload.service' => 'api-gateway',
                ],
                'custom' => [
                    'payload.custom' => fake()->word(),
                ],
            },

            'action' => fake()->randomElement([
                'notify',
                'digest',
                'escalate',
            ]),

            'priority' => fake()->randomElement([
                'critical',
                'high',
                'medium',
                'low',
            ]),

            'is_active' => true,
        ];
    }
}
