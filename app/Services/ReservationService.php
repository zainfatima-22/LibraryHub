<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    /**
     * Create a reservation
     */
    public function createReservation($userId, $bookId)
    {
        DB::beginTransaction();
        try {
            $user = User::findOrFail($userId);
            $book = Book::findOrFail($bookId);

            // Check if book is available
            if ($book->available_copies > 0) {
                throw new \Exception('Book is available. Please borrow instead of reserving.');
            }

            // Check if user already has a reservation for this book
            $existingReservation = Reservation::where('user_id', $userId)
                ->where('book_id', $bookId)
                ->where('status', 'pending')
                ->first();

            if ($existingReservation) {
                throw new \Exception('You already have a pending reservation for this book');
            }

            // Check if user already has this book on loan
            $activeLoan = $user->bookUsers()
                ->where('borrowable_id', $bookId)
                ->where('borrowable_type', Book::class)
                ->whereNull('returned_at')
                ->first();

            if ($activeLoan) {
                throw new \Exception('You already have this book on loan');
            }

            // Get queue position
            $queuePosition = Reservation::where('book_id', $bookId)
                ->where('status', 'pending')
                ->count() + 1;

            // Create reservation
            $reservation = Reservation::create([
                'user_id' => $userId,
                'book_id' => $bookId,
                'status' => 'pending',
                'reserved_at' => now(),
                'queue_position' => $queuePosition,
            ]);

            DB::commit();
            return $reservation->load(['book', 'user']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Cancel a reservation
     */
    public function cancelReservation($reservationId)
    {
        DB::beginTransaction();
        try {
            $reservation = Reservation::findOrFail($reservationId);

            if ($reservation->status !== 'pending') {
                throw new \Exception('Only pending reservations can be cancelled');
            }

            $reservation->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            // Update queue positions for remaining reservations
            $this->updateQueuePositions($reservation->book_id);

            DB::commit();
            return $reservation;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Fulfill a reservation (when book becomes available)
     */
    public function fulfillReservation($reservationId)
    {
        DB::beginTransaction();
        try {
            $reservation = Reservation::findOrFail($reservationId);

            if ($reservation->status !== 'pending') {
                throw new \Exception('Only pending reservations can be fulfilled');
            }

            $reservation->update([
                'status' => 'fulfilled',
                'fulfilled_at' => now(),
            ]);

            // Update queue positions
            $this->updateQueuePositions($reservation->book_id);

            DB::commit();
            return $reservation;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get user's reservations
     */
    public function getUserReservations($userId, $status = null)
    {
        $query = Reservation::with('book')
            ->where('user_id', $userId);

        if ($status) {
            $query->where('status', $status);
        }

        return $query->orderBy('reserved_at', 'desc')->get();
    }

    /**
     * Get reservation queue for a book
     */
    public function getBookReservationQueue($bookId)
    {
        return Reservation::with('user')
            ->where('book_id', $bookId)
            ->where('status', 'pending')
            ->orderBy('queue_position', 'asc')
            ->get();
    }

    /**
     * Notify next user in queue when book becomes available
     */
    public function notifyNextInQueue($bookId)
    {
        $nextReservation = Reservation::where('book_id', $bookId)
            ->where('status', 'pending')
            ->orderBy('queue_position', 'asc')
            ->first();

        if ($nextReservation) {
            // Here you would send a notification to the user
            // For now, we'll just update the reservation status
            $nextReservation->update([
                'status' => 'ready',
                'notified_at' => now(),
            ]);

            return $nextReservation;
        }

        return null;
    }

    /**
     * Update queue positions after cancellation or fulfillment
     */
    private function updateQueuePositions($bookId)
    {
        $reservations = Reservation::where('book_id', $bookId)
            ->where('status', 'pending')
            ->orderBy('reserved_at', 'asc')
            ->get();

        $position = 1;
        foreach ($reservations as $reservation) {
            $reservation->update(['queue_position' => $position]);
            $position++;
        }
    }

    /**
     * Get reservation statistics
     */
    public function getReservationStatistics()
    {
        return [
            'total_pending' => Reservation::where('status', 'pending')->count(),
            'total_fulfilled' => Reservation::where('status', 'fulfilled')->count(),
            'total_cancelled' => Reservation::where('status', 'cancelled')->count(),
            'total_ready' => Reservation::where('status', 'ready')->count(),
        ];
    }

    /**
     * Check if user can reserve a book
     */
    public function canUserReserve($userId, $bookId)
    {
        $user = User::findOrFail($userId);
        $book = Book::findOrFail($bookId);

        // Check if book is available
        if ($book->available_copies > 0) {
            return false;
        }

        // Check if user already has a reservation
        $existingReservation = Reservation::where('user_id', $userId)
            ->where('book_id', $bookId)
            ->where('status', 'pending')
            ->exists();

        if ($existingReservation) {
            return false;
        }

        // Check if user has active loan
        $activeLoan = $user->bookUsers()
            ->where('borrowable_id', $bookId)
            ->where('borrowable_type', Book::class)
            ->whereNull('returned_at')
            ->exists();

        return !$activeLoan;
    }
}
