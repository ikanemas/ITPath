<?php

namespace Database\Factories;

use App\Models\History;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<History>
 */
class HistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attempt_id' => AttemptFactory::new()->completed(),
            'r_score' => fake()->numberBetween(0, 40),
            'i_score' => fake()->numberBetween(0, 40),
            'a_score' => fake()->numberBetween(0, 40),
            's_score' => fake()->numberBetween(0, 40),
            'e_score' => fake()->numberBetween(0, 40),
            'c_score' => fake()->numberBetween(0, 40),
        ];
    }
}
