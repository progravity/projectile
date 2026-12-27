<?php

namespace Database\Factories;

use App\Models\FollowUp;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FollowUp>
 */
class FollowUpFactory extends Factory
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
            'account_id' => fn (array $attributes) => $this->project($attributes)->account_id,
            'author_type' => 'user',
            'author_id' => fn (array $attributes) => $this->project($attributes)->account->owner_id,
            'text' => fake()->sentence(),
        ];
    }

    public function closed(): static
    {
        return $this->state(['closed_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function project(array $attributes): Project
    {
        return Project::query()->whereKey($attributes['project_id'])->sole();
    }
}
