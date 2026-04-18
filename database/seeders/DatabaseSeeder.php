<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Author;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\Member;
use App\Models\Book;
use App\Models\Copy;
use App\Models\Loan;
use App\Models\Fine;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Crear datos maestros
        $authors = Author::factory(12)->create();
        $categories = Category::factory(8)->create();
        $publishers = Publisher::factory(4)->create();
        $members = Member::factory(20)->create();

        // 2. Crear Libros y usar las TABLAS PIVOT
        Book::factory(25)->create()->each(function ($book) use ($authors, $categories) {
            
            // Llena la tabla 'author_book'
            $book->authors()->attach(
                $authors->random(rand(1, 2))->pluck('id')->toArray()
            );

            // Llena la tabla 'book_category'
            $book->categories()->attach(
                $categories->random(rand(1, 2))->pluck('id')->toArray()
            );

            // 3. Crear ejemplares físicos para este libro
            Copy::factory(rand(1, 4))->create(['book_id' => $book->id]);
        });

        // 4. Generar actividad de préstamos
        $copies = Copy::all();

        foreach ($members as $member) {
            // Cada miembro tiene 1 o 2 préstamos aleatorios
            Loan::factory(rand(1, 2))->create([
                'member_id' => $member->id,
                'copy_id' => $copies->random()->id,
            ])->each(function ($loan) {
                // 5. Crear multa si la fecha de devolución es mayor a la fecha límite
                if ($loan->return_date && $loan->return_date > $loan->due_date) {
                    Fine::factory()->create(['loan_id' => $loan->id]);
                }
            });
        }
    }
}