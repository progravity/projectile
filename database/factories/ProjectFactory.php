<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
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
            'prefix' => Str::upper(fake()->unique()->lexify('?????')),
        ];
    }
}
