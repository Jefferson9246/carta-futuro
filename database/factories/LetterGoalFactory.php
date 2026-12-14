<?php

namespace Database\Factories;

use App\Models\Letter;
use App\Models\LetterGoal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterGoal>
 */
class LetterGoalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'letter_id' => Letter::factory(),
            'position' => 0,
            'text' => fake()->randomElement([
                'Ter aprendido a tocar violão',
                'Morar em outra cidade',
                'Correr uma meia maratona',
                'Ter lido 20 livros no ano',
            ]),
        ];
    }
}
