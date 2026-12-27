<?php

namespace Database\Factories;

use App\Actions\Epics\AddIssueToEpic;
use App\Enums\EpicStatus;
use App\Enums\StatusKind;
use App\Models\Epic;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Epic>
 */
class EpicFactory extends Factory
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
            'name' => fake()->unique()->words(3, true),
            'slug' => fn (array $attributes) => Str::slug($attributes['name']),
            'summary' => fake()->sentence(),
            'status' => EpicStatus::Planned,
            'author_type' => 'user',
            'author_id' => fn (array $attributes) => $this->project($attributes)->account->owner_id,
        ];
    }

    /**
     * Fill the run order with new issues that are ready and in Todo.
     */
    public function withIssues(int $count): static
    {
        return $this->afterCreating(function (Epic $epic) use ($count): void {
            Issue::factory()->count($count)->for($epic->project)->status(StatusKind::Todo)->ready()->create()
                ->each(fn (Issue $issue) => app(AddIssueToEpic::class)->handle($epic, $issue->identifier()));
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function project(array $attributes): Project
    {
        return Project::query()->whereKey($attributes['project_id'])->sole();
    }
}
