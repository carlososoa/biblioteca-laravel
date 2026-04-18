<?php

namespace App\Http\Controllers;

use App\Models\Copy;
use App\Models\Book;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CopyController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $copies = Copy::with('book')
            ->when($search, fn ($q) =>
                $q->where('code', 'like', "%{$search}%")
                ->orWhereHas('book', fn ($q) =>
                    $q->where('title', 'like', "%{$search}%")
                )
            )
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Copies/Index', [
            'copies'  => $copies,
            'books'   => Book::all(),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'book_id' => 'required|exists:books,id',
        ]);

        $book = Book::findOrFail($validated['book_id']);

        // contar copias existentes del libro
        $count = $book->copies()->count() + 1;

        // generar código
        $code = 'BOOK-' . $book->id . '-C' . $count;

        Copy::create([
            'book_id' => $book->id,
            'code' => $code,
            'status' => 'available'
        ]);

        return redirect()->back();
    }

    public function update(Request $request, Copy $copy)
    {
        $validated = $request->validate([
            'status' => 'required|in:available,loaned,lost,maintenance'
        ]);

        // el código NO se modifica
        $copy->update([
            'status' => $validated['status']
        ]);

        return redirect()->back();
    }

    // app/Http/Controllers/CopyController.php

    public function destroy(Copy $copy)
    {
        // Verificar préstamo activo
        $activeLoad = $copy->loans()->whereNull('returned_at')->exists();

        if ($activeLoad) {
            return back()->with('error',
                "No se puede eliminar la copia '{$copy->code}' porque tiene un préstamo activo."
            );
        }

        // Verificar multas sin pagar
        $unpaidFine = $copy->loans()
            ->whereHas('fine', fn($q) => $q->where('paid', false))
            ->exists();

        if ($unpaidFine) {
            return back()->with('error',
                "No se puede eliminar la copia '{$copy->code}' porque tiene multas pendientes."
            );
        }

        // Eliminar historial (fines → loans → copy)
        foreach ($copy->loans as $loan) {
            $loan->fine()->delete();
        }
        $copy->loans()->delete();
        $copy->delete();

        return redirect()->back()
            ->with('success', 'Copia eliminada correctamente.');
    }
}