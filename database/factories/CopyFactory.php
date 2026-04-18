<?php
namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

class CopyFactory extends Factory
{
    // database/factories/CopyFactory.php

    public function definition()
    {
        return [
            'book_id' => Book::factory(),
            'code' => strtoupper($this->faker->unique()->bothify('LIB-####-??')),
            // Ajustado a los valores exactos de tu migración:
            'status' => $this->faker->randomElement([
                'available', 
                'loaned', 
                'lost', 
                'maintenance'
            ]),
        ];
    }
}