<?php

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AuthorController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $authors = Author::when($search, fn ($q) =>
                $q->where('name', 'like', "%{$search}%")
            )
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Authors/Index', [
            'authors' => $authors,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255'
        ]);

        Author::create($request->only('name', 'biography'));

        return redirect()->back();
    }

    public function update(Request $request, Author $author)
    {
        $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $author->update($request->only('name', 'biography'));

        return redirect()->back();
    }

    public function destroy(Author $author)
    {
        if ($author->books()->exists()) {
            return back()->with('error',
                "No se puede eliminar al autor '{$author->name}' porque está asociado a " .
                $author->books()->count() . " libro(s)."
            );
        }

        $author->delete();
        return redirect()->route('authors.index')
            ->with('success', 'Autor eliminado correctamente.');
    }
}