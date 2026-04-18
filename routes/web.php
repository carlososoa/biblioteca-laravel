<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\BookController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\CopyController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\FineController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\DashboardController;

Route::get('/', function () {
    return Inertia::render('Dashboard');
});


Route::get('/books/index', function () {
    return Inertia::render('Books');
});

Route::get('books/{book}/detail', [BookController::class, 'detail']);
Route::prefix('books')->name('books.')->group(function () {
    Route::get('search', [BookController::class, 'search'])->name('search');
    Route::get('{book}/copies/available', [BookController::class, 'availableCopies'])->name('copies.available');
});

Route::prefix('members')->name('members.')->group(function () {
    Route::get('search', [MemberController::class, 'searchByDocument'])->name('search');
});

Route::get('loans/active', [LoanController::class, 'active'])->name('loans.active');
Route::post('loans/{loan}/return', [LoanController::class, 'return'])->name('loans.return');

Route::get('fines', [FineController::class, 'index'])->name('fines.index');
Route::patch('fines/{fine}/mark-as-paid', [FineController::class, 'markAsPaid'])->name('fines.markAsPaid');

Route::get('availability', [AvailabilityController::class, 'index'])->name('availability.index');
Route::get('availability/search', [AvailabilityController::class, 'search'])->name('availability.search');

Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

Route::resource('books', BookController::class);
Route::resource('authors', AuthorController::class);
Route::resource('categories', CategoryController::class);
Route::resource('publishers', PublisherController::class);
Route::resource('copies', CopyController::class);
Route::resource('loans', LoanController::class);
Route::resource('members', MemberController::class);



