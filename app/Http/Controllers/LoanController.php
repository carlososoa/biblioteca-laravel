<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Copy;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Models\Fine;

class LoanController extends Controller
{
    // Multa por día de retraso — modificar aquí si cambia la tarifa
    const FINE_PER_DAY = 1000;

    public function index()
    {
        $loans = Loan::with(['member', 'copy.book'])
            ->latest()
            ->paginate(10);

        return Inertia::render('Loans/Index', [
            'loans' => $loans
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'copy_id' => 'required|exists:copies,id',
            'due_date' => 'required|date'
        ]);

         // ── Validar multas pendientes ─────────────────────────────────────────
        $hasUnpaidFines = Fine::whereHas('loan', fn ($q) =>
                $q->where('member_id', $validated['member_id'])
            )
            ->where('paid', false)
            ->exists();

        if ($hasUnpaidFines) {
            return response()->json([
                'message' => 'El miembro tiene multas pendientes de pago y no puede recibir nuevos préstamos.',
            ], 422);
        }

        $copy = Copy::findOrFail($validated['copy_id']);

        if ($copy->status !== 'available') {
            return back()->withErrors([
                'copy' => 'Este ejemplar no está disponible'
            ]);
        }

        $loan = Loan::create([
            'member_id' => $validated['member_id'],
            'copy_id' => $validated['copy_id'],
            'loan_date' => now(),
            'due_date' => $validated['due_date']
        ]);

        $copy->update([
            'status' => 'loaned'
        ]);

        return redirect()->back();
    }


    public function active(): JsonResponse
    {
        $loans = Loan::query()
            ->with([
                'member:id,name,document',
                'copy:id,code,book_id',
                'copy.book:id,title',
                'fine:id,loan_id,amount,paid',
            ])
            ->whereNull('returned_at')
            ->orderBy('due_date')
            ->get()
            ->map(fn ($loan) => [
                'id'           => $loan->id,
                'loan_date'    => $loan->loan_date?->format('Y-m-d') ?? $loan->getRawOriginal('loan_date'),
                'due_date'     => $loan->due_date?->format('Y-m-d') ?? $loan->getRawOriginal('due_date'),
                'is_overdue'   => $loan->is_overdue,
                'overdue_days' => $loan->overdue_days,
                'fine_amount'  => $loan->overdue_days * self::FINE_PER_DAY,
                'member'       => $loan->member,
                'copy'         => $loan->copy,
            ]);

        return response()->json(['data' => $loans]);
    }

    public function return(Loan $loan): JsonResponse
    {
        if ($loan->returned_at) {
            return response()->json([
                'message' => 'Este préstamo ya fue devuelto.',
            ], 422);
        }

        $overdueDays = $loan->overdue_days;
        $fineAmount  = $overdueDays * self::FINE_PER_DAY;

        DB::transaction(function () use ($loan, $overdueDays, $fineAmount) {
            $loan->update(['returned_at' => today()]);

            $loan->copy()->update(['status' => 'available']);

            if ($overdueDays > 0) {
                Fine::create([
                    'loan_id' => $loan->id,
                    'amount'  => $fineAmount,
                    'paid'    => false,
                ]);
            }
        });

        return response()->json([
            'data' => [
                'returned'     => true,
                'overdue_days' => $overdueDays,
                'fine_amount'  => $fineAmount,
                'has_fine'     => $overdueDays > 0,
            ],
        ]);
    }
}