<?php

namespace Database\Factories;

use App\Models\WebhookSource;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WebhookSource>
 */
class WebhookSourceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source_key' => fake()->unique()->slug(), // or word()
            'source_type' => fake()->randomElement([
                'github',
                'stripe',
                'monitoring',
                'custom',
            ]),
            'name' => fake()->company(),
            'signing_secret' => Str::random(32),
            'event_mappings' => null,
            'is_active' => true,
        ];
    }
}
