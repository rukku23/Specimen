<?php

namespace Database\Factories;

use App\Models\Board;
use Illuminate\Database\Eloquent\Factories\Factory;

class ColumnFactory extends Factory
{
    public function definition()
    {
        return [
            'board_id' => Board::factory(),
            'name' => fake()->word(),
            'position' => 0,
        ];
    }
}
