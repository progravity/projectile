<?php

namespace Database\Factories;

use App\Models\Domain;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Domain>
 */
class DomainFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'account_id' => fn (array $attributes) => Project::query()->whereKey($attributes['project_id'])->sole()->account_id,
            'name' => fake()->unique()->words(2, true),
        ];
    }
}
