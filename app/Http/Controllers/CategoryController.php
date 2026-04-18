<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $categories = Category::when($search, fn ($q) =>
                $q->where('name', 'like', "%{$search}%")
            )
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Categories/Index', [
            'categories' => $categories,
            'filters'    => ['search' => $search],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $exists = Category::whereRaw('LOWER(name) = ?', [strtolower($request->name)])
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'name' => 'Esta categoría ya existe'
            ]);
        }

        Category::create([
            'name' => $request->name
        ]);

        return redirect()->back();
    }

    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $exists = Category::whereRaw('LOWER(name) = ?', [strtolower($request->name)])
            ->where('id', '!=', $category->id)
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'name' => 'Esta categoría ya existe'
            ]);
        }

        $category->update([
            'name' => $request->name
        ]);

        return redirect()->back();
    }

    public function destroy(Category $category)
    {
        if ($category->books()->exists()) {
            return back()->with('error',
                "No se puede eliminar la categoría '{$category->name}' porque está asociada a " .
                $category->books()->count() . " libro(s)."
            );
        }

        $category->delete();
        return redirect()->route('categories.index')
            ->with('success', 'Categoría eliminada correctamente.');
    }
}