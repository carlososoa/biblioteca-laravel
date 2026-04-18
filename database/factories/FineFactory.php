<?php
namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class FineFactory extends Factory
{
    public function definition()
    {
        return [
            'amount' => $this->faker->randomFloat(2, 5, 100),
            'paid' => $this->faker->boolean(30), // 30% de probabilidad de estar pagada
        ];
    }
}