<?php

namespace App\Http\Controllers;

use App\Models\Fine;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FineController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $fines = Fine::with(['loan.member', 'loan.copy.book'])
            ->where('paid', false)
            ->when($search, fn ($q) =>
                $q->whereHas('loan.member', fn ($q) =>
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('document', 'like', "%{$search}%")
                )
            )
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Fines/Index', [
            'fines'   => $fines,
            'filters' => ['search' => $search],
        ]);
    }

    public function markAsPaid(Fine $fine)
    {
        if ($fine->paid) {
            return back()->withErrors(['fine' => 'Esta multa ya fue pagada.']);
        }

        $fine->update(['paid' => true]);

        return back()->with('success', 'Multa marcada como pagada correctamente.');
    }
}