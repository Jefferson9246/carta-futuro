<?php

namespace Database\Factories;

use App\Models\Capsule;
use App\Models\CapsuleContribution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CapsuleContribution>
 */
class CapsuleContributionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'capsule_id' => Capsule::factory()->collecting(),
            'author_email' => fake()->unique()->safeEmail(),
            'author_name' => fake()->firstName(),
            'body' => fake()->paragraph(),
            'confirmed_at' => now(),
        ];
    }

    public function unconfirmed(): static
    {
        return $this->state(fn () => ['confirmed_at' => null]);
    }
}
