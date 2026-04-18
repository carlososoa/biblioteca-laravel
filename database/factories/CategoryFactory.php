<?php
namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    public function definition()
    {
        return [
            'name' => $this->faker->unique()->randomElement([
                'Ficción', 'Ciencia Ficción', 'Terror', 'Historia', 
                'Programación', 'Biografías', 'Fantasía', 'Ensayo'
            ]),
        ];
    }
}