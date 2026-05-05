<?php

namespace Database\Factories;

use App\Models\Notification;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'channel' => 'webhook',
            'subject' => fake()->sentence(),
            'body' => fake()->paragraph(),
            'payload' => null,
            'status' => 'pending',
            'sent_at' => null,
        ];
    }
}
