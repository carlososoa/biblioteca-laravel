<?php
namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class LoanFactory extends Factory
{
    public function definition()
    {
        $loanDate = $this->faker->dateTimeBetween('-1 month', 'now');
        return [
            'loan_date' => $loanDate,
            'due_date' => (clone $loanDate)->modify('+15 days'),
            'returned_at' => $this->faker->optional(0.7)->dateTimeBetween($loanDate, '+20 days'), // <--- Cambiado
        ];
    }
}