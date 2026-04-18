<?php

namespace App\Http\Controllers;

use App\Models\Copy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        // ─── Cards ───────────────────────────────────────────────────────────
        $activeLoans = Loan::whereNull('returned_at')->count();

        $overdueLoans = Loan::whereNull('returned_at')
            ->where('due_date', '<', today())
            ->count();

        $pendingFines     = Fine::where('paid', false)->count();
        $pendingFinesAmount = Fine::where('paid', false)->sum('amount');

        $activeMembers = Loan::whereNull('returned_at')
            ->distinct('member_id')
            ->count('member_id');

        $availableCopies = Copy::where('status', 'available')->count();

        // ─── Top préstamos vencidos ───────────────────────────────────────────
        $topOverdueLoans = Loan::with([
                'member:id,name,document',
                'copy:id,code,book_id',
                'copy.book:id,title',
            ])
            ->whereNull('returned_at')
            ->where('due_date', '<', today())
            ->orderBy('due_date')
            ->limit(5)
            ->get()
            ->map(fn ($loan) => [
                'id'           => $loan->id,
                'member'       => $loan->member,
                'book_title'   => $loan->copy->book->title,
                'copy_code'    => $loan->copy->code,
                'due_date'     => $loan->due_date->format('Y-m-d'),
                'overdue_days' => today()->diffInDays($loan->due_date),
            ]);

        // ─── Top multas pendientes ────────────────────────────────────────────
        $topFines = Fine::with([
                'loan.member:id,name,document',
                'loan.copy:id,code,book_id',
                'loan.copy.book:id,title',
            ])
            ->where('paid', false)
            ->orderBy('amount', 'desc')
            ->limit(5)
            ->get()
            ->map(fn ($fine) => [
                'id'         => $fine->id,
                'amount'     => $fine->amount,
                'member'     => $fine->loan->member,
                'book_title' => $fine->loan->copy->book->title,
                'created_at' => $fine->created_at->format('Y-m-d'),
            ]);

        // ─── Libros más prestados ─────────────────────────────────────────────
        $topBooks = Loan::select('copy_id', DB::raw('count(*) as total_loans'))
            ->with('copy:id,book_id', 'copy.book:id,title')
            ->groupBy('copy_id')
            ->orderByDesc('total_loans')
            ->limit(5)
            ->get()
            ->map(fn ($loan) => [
                'title'       => $loan->copy->book->title,
                'total_loans' => $loan->total_loans,
            ]);

        return Inertia::render('Dashboard', [
            'stats' => [
                'active_loans'          => $activeLoans,
                'overdue_loans'         => $overdueLoans,
                'pending_fines'         => $pendingFines,
                'pending_fines_amount'  => $pendingFinesAmount,
                'active_members'        => $activeMembers,
                'available_copies'      => $availableCopies,
            ],
            'top_overdue_loans' => $topOverdueLoans,
            'top_fines'         => $topFines,
            'top_books'         => $topBooks,
        ]);
    }
}