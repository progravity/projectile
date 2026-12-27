<?php

namespace Database\Factories;

use App\Enums\IntegrationRole;
use App\Models\Integration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Integration>
 */
class IntegrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => fn () => User::factory()->withAccount()->create()->current_account_id,
            'name' => fake()->unique()->words(2, true),
            'role' => IntegrationRole::Planner,
            'is_active' => true,
        ];
    }

    public function builder(): static
    {
        return $this->state(['role' => IntegrationRole::Builder]);
    }

    public function off(): static
    {
        return $this->state(['is_active' => false]);
    }
}
