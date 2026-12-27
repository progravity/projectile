<?php

namespace Database\Factories;

use App\Enums\RunResult;
use App\Models\Epic;
use App\Models\Run;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Run>
 */
class RunFactory extends Factory
{
    /**
     * Define the model's default state: a run going on an epic.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'epic_id' => Epic::factory(),
            'project_id' => fn (array $attributes) => $this->epic($attributes)->project_id,
            'account_id' => fn (array $attributes) => $this->epic($attributes)->account_id,
            'author_type' => 'user',
            'author_id' => fn (array $attributes) => $this->epic($attributes)->account->owner_id,
            'model' => 'Test model',
            'result' => RunResult::Running,
            'started_at' => now(),
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function epic(array $attributes): Epic
    {
        return Epic::query()->whereKey($attributes['epic_id'])->sole();
    }
}
