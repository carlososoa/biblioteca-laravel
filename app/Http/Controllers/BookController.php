<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Author;
use App\Models\Category;
use App\Models\Publisher;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Http\JsonResponse;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $books = Book::with(['authors', 'categories', 'publisher'])
            ->when($search, function ($query) use ($search) {

                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%")
                    ->orWhereHas('authors', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });

            })
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Books', [
            'books' => $books,
            'filters' => [
                'search' => $search
            ], 
            'authors' => Author::all(),
            'categories' => Category::all(),
            'publishers' => Publisher::all(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Books/Create', [
            'authors' => Author::all(),
            'categories' => Category::all(),
            'publishers' => Publisher::all(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'isbn' => ['nullable', 'string', 'max:50', 'unique:books,isbn'],
            'publisher_id' => 'nullable|exists:publishers,id',
            'published_year' => 'required|integer|min:1000|max:' . date('Y'),
            'description' => 'nullable|string',
            'authors' => 'array',
            'categories' => 'array'
        ]);

        $book = Book::create($validated);

        if ($request->authors) {
            $book->authors()->sync($request->authors);
        }

        if ($request->categories) {
            $book->categories()->sync($request->categories);
        }

        return redirect()->route('books.index');
    }

    public function show(Book $book)
    {
        $book->load(['authors', 'categories', 'publisher', 'copies']);

        return Inertia::render('Books/Show', [
            'book' => $book
        ]);
    }

    public function edit(Book $book)
    {
        return Inertia::render('Books/Edit', [
            'book' => $book->load(['authors', 'categories']),
            'authors' => Author::all(),
            'categories' => Category::all(),
            'publishers' => Publisher::all(),
        ]);
    }

    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'isbn' => 'nullable|string|max:50',
            'publisher_id' => 'nullable|exists:publishers,id',
            'published_year' => 'required|integer|min:1000|max:' . date('Y'),
            'description' => 'nullable|string',
        ]);

        $book->update($validated);

        $book->authors()->sync($request->authors ?? []);
        $book->categories()->sync($request->categories ?? []);

        return redirect()->route('books.index');
    }

    

    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $books = Book::query()
            ->with(['authors', 'publisher'])
            ->withCount([
                'copies as available_copies_count' => fn ($q) =>
                    $q->where('status', 'available'),
            ])
            ->where(function ($query) use ($request) {
                $query->where('title', 'like', "%{$request->q}%")
                      ->orWhere('isbn', 'like', "%{$request->q}%");
            })
            ->limit(15)
            ->get();

        return response()->json([
            'data' => $books,
        ]);
    }

    public function availableCopies(Book $book): JsonResponse
    {
        $copies = $book->copies()
            ->where('status', 'available')
            ->select(['id', 'code', 'status'])
            ->orderBy('code')
            ->get();

        return response()->json([
            'data' => [
                'book'    => $book->only(['id', 'title', 'isbn']),
                'copies'  => $copies,
            ],
        ]);
    }
    // app/Http/Controllers/BookController.php

    public function destroy(Book $book)
    {
        // Verificar si alguna copia tiene préstamos activos (no devueltos)
        $activeLoans = $book->copies()
            ->whereHas('loans', fn($q) => $q->whereNull('returned_at'))
            ->exists();

        if ($activeLoans) {
            return back()->with('error',
                "No se puede eliminar el libro '{$book->title}' porque tiene préstamos activos."
            );
        }

        // Verificar si alguna copia tiene préstamos con multas pendientes
        $unpaidFines = $book->copies()
            ->whereHas('loans.fine', fn($q) => $q->where('paid', false))
            ->exists();

        if ($unpaidFines) {
            return back()->with('error',
                "No se puede eliminar el libro '{$book->title}' porque tiene multas pendientes de pago."
            );
        }

        // Si pasa las validaciones, eliminar en orden correcto
        // 1. Desvincular tablas intermedias
        $book->authors()->detach();
        $book->categories()->detach();

        // 2. Eliminar fines y loans de cada copia
        foreach ($book->copies as $copy) {
            foreach ($copy->loans as $loan) {
                $loan->fine()->delete();
            }
            $copy->loans()->delete();
        }

        // 3. Eliminar copias
        $book->copies()->delete();

        // 4. Eliminar libro
        $book->delete();

        return redirect()->route('books.index')
            ->with('success', 'Libro eliminado correctamente.');
    }
}