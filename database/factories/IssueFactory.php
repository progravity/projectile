<?php

namespace Database\Factories;

use App\Enums\StatusKind;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\Sequence;

/**
 * @extends Factory<Issue>
 */
class IssueFactory extends Factory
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
            'number' => 1,
            'title' => fake()->sentence(),
            'status_id' => fn (array $attributes) => $this->project($attributes)->account
                ->statuses()->where('kind', StatusKind::Backlog)->sole()->id,
            'author_type' => 'user',
            'author_id' => fn (array $attributes) => $this->project($attributes)->account->owner_id,
        ];
    }

    /**
     * Number issues on from the project's last one. Several made at once are
     * all built before the first is saved, so each counts its place among them.
     */
    public function configure(): static
    {
        return $this->sequence(function (Sequence $sequence): array {
            $place = $sequence->index + 1;

            return [
                'number' => fn (array $attributes) => (int) $this->project($attributes)->issues()->max('number') + $place,
            ];
        });
    }

    /**
     * Put the issue in the account's status of this kind.
     */
    public function status(StatusKind $kind): static
    {
        return $this->state(fn (array $attributes) => [
            'status_id' => fn (array $attributes) => $this->project($attributes)->account
                ->statuses()->where('kind', $kind)->sole()->id,
        ]);
    }

    public function ready(): static
    {
        return $this->state(['is_ready' => true]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function project(array $attributes): Project
    {
        return Project::query()->whereKey($attributes['project_id'])->sole();
    }
}
