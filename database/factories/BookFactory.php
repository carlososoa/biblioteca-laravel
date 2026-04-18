<?php

namespace Database\Factories;

use App\Models\Publisher;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookFactory extends Factory
{
    public function definition()
    {
        return [
            'title' => $this->faker->sentence(4),
            'isbn' => $this->faker->unique()->isbn13(),
            'publisher_id' => Publisher::factory(), // Crea una editorial automáticamente
            'published_year' => $this->faker->year(),
            'description' => $this->faker->paragraph(),
        ];
    }
}