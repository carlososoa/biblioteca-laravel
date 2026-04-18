<?php

namespace App\Http\Controllers;

use App\Models\Publisher;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublisherController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $publishers = Publisher::when($search, fn ($q) =>
                $q->where('name', 'like', "%{$search}%")
            )
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Publishers/Index', [
            'publishers' => $publishers,
            'filters'    => ['search' => $search],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255'
        ]);

        Publisher::create([
            'name' => $request->name
        ]);

        return redirect()->back();
    }

    public function update(Request $request, Publisher $publisher)
    {
        $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $publisher->update([
            'name' => $request->name
        ]);

        return redirect()->back();
    }

    public function destroy1(Publisher $publisher)
    {
        $publisher->delete();

        return redirect()->back();
    }

    

    public function destroy(Publisher $publisher)
    {
        if ($publisher->books()->exists()) {
            return back()->with('error', 
                "No se puede eliminar la editorial '{$publisher->name}' porque tiene " .
                $publisher->books()->count() . " libro(s) asociado(s)."
            );
        }

        $publisher->delete();
        
        return redirect()->back()->with('success', 'Editorial eliminada correctamente.');
    }
    
}