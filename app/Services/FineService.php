<?php

namespace App\Services;

use App\Models\Fine;
use App\Models\BookUser;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FineService
{
    const FINE_PER_DAY = 5.00; // Fine amount per day

    /**
     * Create overdue fine for a loan
     */
    public function createOverdueFine($loan)
    {
        // Check if fine already exists for this loan
        $existingFine = Fine::where('book_user_id', $loan->id)->first();

        if ($existingFine) {
            // Update existing fine
            return $this->updateOverdueFine($existingFine, $loan);
        }

        $daysOverdue = Carbon::parse($loan->due_date)->diffInDays(now());
        $amount = $daysOverdue * self::FINE_PER_DAY;

        return Fine::create([
            'user_id' => $loan->user_id,
            'book_user_id' => $loan->id,
            'amount' => $amount,
            'reason' => 'Overdue book return',
            'status' => 'unpaid',
        ]);
    }

    /**
     * Update overdue fine amount
     */
    public function updateOverdueFine($fine, $loan)
    {
        $daysOverdue = Carbon::parse($loan->due_date)->diffInDays(now());
        $amount = $daysOverdue * self::FINE_PER_DAY;

        $fine->update([
            'amount' => $amount,
        ]);

        return $fine;
    }

    /**
     * Calculate fine for a loan
     */
    public function calculateFine($loanId)
    {
        $loan = BookUser::findOrFail($loanId);

        if (!$loan->due_date || $loan->due_date >= now()) {
            return 0;
        }

        $daysOverdue = Carbon::parse($loan->due_date)->diffInDays(now());
        return $daysOverdue * self::FINE_PER_DAY;
    }

    /**
     * Get user's fines
     */
    public function getUserFines($userId, $status = null)
    {
        $query = Fine::with('bookUser.borrowable')
            ->where('user_id', $userId);

        if ($status) {
            $query->where('status', $status);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get total unpaid fines for user
     */
    public function getTotalUnpaidFines($userId)
    {
        return Fine::where('user_id', $userId)
            ->where('status', 'unpaid')
            ->sum('amount');
    }

    /**
     * Mark fine as paid
     */
    public function markFineAsPaid($fineId, $paymentId = null)
    {
        $fine = Fine::findOrFail($fineId);

        $fine->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        return $fine;
    }

    /**
     * Generate fines for all overdue loans
     */
    public function generateOverdueFines()
    {
        $overdueLoans = BookUser::whereNull('returned_at')
            ->where('due_date', '<', now())
            ->get();

        $finesCreated = 0;
        $finesUpdated = 0;

        foreach ($overdueLoans as $loan) {
            $existingFine = Fine::where('book_user_id', $loan->id)->first();

            if ($existingFine) {
                $this->updateOverdueFine($existingFine, $loan);
                $finesUpdated++;
            } else {
                $this->createOverdueFine($loan);
                $finesCreated++;
            }
        }

        return [
            'created' => $finesCreated,
            'updated' => $finesUpdated,
            'total' => $finesCreated + $finesUpdated,
        ];
    }

    /**
     * Get fine statistics
     */
    public function getFineStatistics()
    {
        return [
            'total_unpaid_fines' => Fine::where('status', 'unpaid')->sum('amount'),
            'total_paid_fines' => Fine::where('status', 'paid')->sum('amount'),
            'total_fines_count' => Fine::count(),
            'unpaid_fines_count' => Fine::where('status', 'unpaid')->count(),
        ];
    }

    /**
     * Waive fine
     */
    public function waiveFine($fineId, $reason = null)
    {
        $fine = Fine::findOrFail($fineId);

        $fine->update([
            'status' => 'waived',
            'reason' => $reason ?? $fine->reason,
        ]);

        return $fine;
    }
}
