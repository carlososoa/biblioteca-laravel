<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Http\JsonResponse;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $members = Member::when($search, function ($query) use ($search) {

            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('document', 'like', "%{$search}%");

        })
        ->orderBy('name')
        ->paginate(10)
        ->withQueryString();

        return Inertia::render('Members/Index', [
            'members' => $members,
            'filters' => [
                'search' => $search
            ]
        ]);
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'document' => 'required|string|max:50|unique:members,document',
            'email' => 'nullable|email|max:255',
            'phone' => ['nullable','regex:/^[0-9+\-\s]{7,20}$/'],
            'address' => 'nullable|string|max:255',
        ]);

        Member::create($validated);

        return redirect()->back();
    }


    public function update(Request $request, Member $member)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'document' => "required|string|max:50|unique:members,document,{$member->id}",
            'email' => 'nullable|email|max:255',
            'phone' => ['nullable','regex:/^[0-9+\-\s]{7,20}$/'],
            'address' => 'nullable|string|max:255',
        ]);

        $member->update($validated);

        return redirect()->back();
    }


    // app/Http/Controllers/MemberController.php

    public function destroy(Member $member)
    {
        // Préstamos activos
        $activeLoans = $member->loans()->whereNull('returned_at')->exists();

        if ($activeLoans) {
            return back()->with('error',
                "No se puede eliminar al miembro '{$member->name}' porque tiene préstamos activos."
            );
        }

        // Multas sin pagar
        $unpaidFines = $member->loans()
            ->whereHas('fine', fn($q) => $q->where('paid', false))
            ->exists();

        if ($unpaidFines) {
            return back()->with('error',
                "No se puede eliminar al miembro '{$member->name}' porque tiene multas pendientes."
            );
        }

        // Eliminar historial
        foreach ($member->loans as $loan) {
            $loan->fine()->delete();
        }
        $member->loans()->delete();
        $member->delete();

        return redirect()->route('members.index')
            ->with('success', 'Miembro eliminado correctamente.');
    }

    public function searchByDocument(Request $request): JsonResponse
    {
        $request->validate([
            'document' => ['required', 'string', 'min:3', 'max:20'],
        ]);

        $member = Member::query()
            ->where('document', $request->document)
            ->withCount([
                'loans as active_loans_count' => fn ($q) =>
                    $q->whereNull('returned_at'),
            ])
            ->first();

        if (! $member) {
            return response()->json([
                'message' => 'Miembro no encontrado.',
            ], 404);
        }

        return response()->json([
            'data' => $member->only([
                'id', 'name', 'document', 'email', 'phone',
            ]) + ['active_loans_count' => $member->active_loans_count],
        ]);
    }
}