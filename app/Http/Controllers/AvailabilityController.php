<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AvailabilityController extends Controller
{
    public function index()
    {
        return Inertia::render('Availability/Index');
    }

    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $books = Book::query()
            ->with([
                'authors:id,name',
                'copies' => fn ($q) => $q
                    ->with([
                        'loans' => fn ($q) => $q
                            ->whereNull('returned_at')
                            ->with('member:id,name,document'),
                    ])
                    ->select(['id', 'book_id', 'code', 'status']),
            ])
            ->withCount([
                'copies as available_copies_count' => fn ($q) =>
                    $q->where('status', 'available'),
            ])
            ->where(fn ($q) => $q
                ->where('title', 'like', "%{$request->q}%")
                ->orWhere('isbn', 'like', "%{$request->q}%")
            )
            ->limit(10)
            ->get()
            ->map(fn ($book) => [
                'id'                     => $book->id,
                'title'                  => $book->title,
                'isbn'                   => $book->isbn,
                'available_copies_count' => $book->available_copies_count,
                'authors'                => $book->authors->pluck('name')->join(', '),
                'copies'                 => $book->copies->map(fn ($copy) => [
                    'id'          => $copy->id,
                    'code'        => $copy->code,
                    'status'      => $copy->status,
                    'active_loan' => $copy->loans->first() ? [
                        'due_date' => $copy->loans->first()->due_date->format('Y-m-d'),
                        'member'   => $copy->loans->first()->member,
                    ] : null,
                ]),
            ]);

        return response()->json(['data' => $books]);
    }
}