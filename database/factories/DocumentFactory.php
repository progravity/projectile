<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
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
            'title' => fake()->sentence(3),
            'body' => fake()->paragraph(),
            'author_type' => 'user',
            'author_id' => fn (array $attributes) => Account::query()->whereKey($attributes['account_id'])->sole()->owner_id,
        ];
    }
}
