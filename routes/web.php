<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\FineController;
use App\Http\Controllers\DashboardController;

// Home
Route::get('/', function () {
    return view('welcome');
});

// Books
Route::get('/books', [BookController::class, 'index'])->name('books.index');
Route::get('/books/search', [BookController::class, 'search'])->name('books.search');
Route::get('/books/{id}', [BookController::class, 'show'])->name('books.show');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Loans
    Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
    Route::post('/loans/borrow', [LoanController::class, 'borrow'])->name('loans.borrow');
    Route::post('/loans/{id}/return', [LoanController::class, 'return'])->name('loans.return');
    Route::post('/loans/{id}/renew', [LoanController::class, 'renew'])->name('loans.renew');
    Route::get('/loans/history', [LoanController::class, 'history'])->name('loans.history');

    // Reservations
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
    Route::delete('/reservations/{id}', [ReservationController::class, 'destroy'])->name('reservations.destroy');

    // Fines
    Route::get('/fines', [FineController::class, 'index'])->name('fines.index');
    Route::get('/fines/total', [FineController::class, 'total'])->name('fines.total');
});

// Admin Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/loans/overdue', [LoanController::class, 'overdue'])->name('admin.loans.overdue');
    Route::get('/loans/statistics', [LoanController::class, 'statistics'])->name('admin.loans.statistics');
    Route::post('/fines/generate', [FineController::class, 'generate'])->name('admin.fines.generate');
    Route::get('/fines/statistics', [FineController::class, 'statistics'])->name('admin.fines.statistics');
    Route::post('/fines/{id}/waive', [FineController::class, 'waive'])->name('admin.fines.waive');
    Route::get('/reservations/statistics', [ReservationController::class, 'statistics'])->name('admin.reservations.statistics');
});
