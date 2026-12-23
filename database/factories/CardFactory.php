<?php

namespace Database\Factories;

use App\Models\Column;
use Illuminate\Database\Eloquent\Factories\Factory;

class CardFactory extends Factory
{
    public function definition()
    {
        return [
            'column_id' => Column::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'position' => 0,
        ];
    }
}
