<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => fake()->uuid(), 
            'name' => fake()->company(),
            'api_token' => fake()->uuid(),
            'plan' => 'free',
            'timezone' => 'Asia/Kuala_Lumpur',
        ];
    }
}
