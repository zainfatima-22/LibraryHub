<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookUser;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LoanService
{
    const MAX_LOANS_PER_USER = 5;
    const LOAN_DURATION_DAYS = 14;
    const RENEWAL_LIMIT = 2;

    /**
     * Borrow a book
     */
    public function borrowBook($userId, $bookId)
    {
        DB::beginTransaction();
        try {
            $user = User::findOrFail($userId);
            $book = Book::findOrFail($bookId);

            // Check if user can borrow
            if (!$this->canUserBorrow($userId)) {
                throw new \Exception('User has reached maximum loan limit or has unpaid fines');
            }

            // Check if book is available
            if ($book->available_copies <= 0) {
                throw new \Exception('Book is not available');
            }

            // Check if user already has this book
            $existingLoan = BookUser::where('user_id', $userId)
                ->where('borrowable_id', $bookId)
                ->where('borrowable_type', Book::class)
                ->whereNull('returned_at')
                ->first();

            if ($existingLoan) {
                throw new \Exception('User already has this book on loan');
            }

            // Create loan
            $loan = BookUser::create([
                'user_id' => $userId,
                'borrowable_id' => $bookId,
                'borrowable_type' => Book::class,
                'borrowed_at' => now(),
                'due_date' => now()->addDays(self::LOAN_DURATION_DAYS),
                'renewal_count' => 0,
            ]);

            // Decrease available copies
            $book->decrement('available_copies');

            DB::commit();
            return $loan->load('borrowable');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Return a book
     */
    public function returnBook($loanId)
    {
        DB::beginTransaction();
        try {
            $loan = BookUser::findOrFail($loanId);

            if ($loan->returned_at) {
                throw new \Exception('Book already returned');
            }

            // Mark as returned
            $loan->update([
                'returned_at' => now(),
            ]);

            // Increase available copies
            $book = Book::findOrFail($loan->borrowable_id);
            $book->increment('available_copies');

            // Check if overdue and create fine
            if ($loan->due_date < now()) {
                $this->createOverdueFine($loan);
            }

            DB::commit();
            return $loan;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Renew a loan
     */
    public function renewLoan($loanId)
    {
        DB::beginTransaction();
        try {
            $loan = BookUser::findOrFail($loanId);

            if ($loan->returned_at) {
                throw new \Exception('Cannot renew returned book');
            }

            if ($loan->renewal_count >= self::RENEWAL_LIMIT) {
                throw new \Exception('Maximum renewal limit reached');
            }

            if ($loan->due_date < now()) {
                throw new \Exception('Cannot renew overdue book');
            }

            // Check if book has reservations
            $book = Book::findOrFail($loan->borrowable_id);
            if ($book->reservations()->where('status', 'pending')->count() > 0) {
                throw new \Exception('Cannot renew book with pending reservations');
            }

            // Renew loan
            $loan->update([
                'due_date' => Carbon::parse($loan->due_date)->addDays(self::LOAN_DURATION_DAYS),
                'renewal_count' => $loan->renewal_count + 1,
            ]);

            DB::commit();
            return $loan;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get user's active loans
     */
    public function getUserActiveLoans($userId)
    {
        return BookUser::with('borrowable')
            ->where('user_id', $userId)
            ->whereNull('returned_at')
            ->orderBy('due_date', 'asc')
            ->get();
    }

    /**
     * Get user's loan history
     */
    public function getUserLoanHistory($userId)
    {
        return BookUser::with('borrowable')
            ->where('user_id', $userId)
            ->whereNotNull('returned_at')
            ->orderBy('returned_at', 'desc')
            ->paginate(10);
    }

    /**
     * Get overdue loans
     */
    public function getOverdueLoans()
    {
        return BookUser::with(['user', 'borrowable'])
            ->whereNull('returned_at')
            ->where('due_date', '<', now())
            ->get();
    }

    /**
     * Check if user can borrow
     */
    public function canUserBorrow($userId)
    {
        $user = User::findOrFail($userId);

        // Check active loans count
        $activeLoansCount = BookUser::where('user_id', $userId)
            ->whereNull('returned_at')
            ->count();

        if ($activeLoansCount >= self::MAX_LOANS_PER_USER) {
            return false;
        }

        // Check for unpaid fines
        $unpaidFines = $user->fines()->where('status', 'unpaid')->sum('amount');
        if ($unpaidFines > 0) {
            return false;
        }

        return true;
    }

    /**
     * Create overdue fine
     */
    private function createOverdueFine($loan)
    {
        $fineService = new FineService();
        return $fineService->createOverdueFine($loan);
    }

    /**
     * Get loan statistics
     */
    public function getLoanStatistics()
    {
        return [
            'total_active_loans' => BookUser::whereNull('returned_at')->count(),
            'total_overdue_loans' => BookUser::whereNull('returned_at')
                ->where('due_date', '<', now())
                ->count(),
            'total_loans_today' => BookUser::whereDate('borrowed_at', today())->count(),
            'total_returns_today' => BookUser::whereDate('returned_at', today())->count(),
        ];
    }
}
