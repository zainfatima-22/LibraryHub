<?php

namespace App\Http\Controllers;

use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ReservationController extends Controller
{
    protected $reservationService;

    public function __construct(ReservationService $reservationService)
    {
        $this->reservationService = $reservationService;
    }

    /**
     * Get user's reservations
     */
    public function index(Request $request)
    {
        try {
            $userId = $request->user_id ?? Auth::id();
            $status = $request->status;
            $reservations = $this->reservationService->getUserReservations($userId, $status);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $reservations
                ]);
            }

            return view('reservations.index', compact('reservations'));
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Create a reservation
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'book_id' => 'required|exists:books,id',
            'user_id' => 'sometimes|exists:users,id',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            return back()->withErrors($validator);
        }

        try {
            $userId = $request->user_id ?? Auth::id();
            $reservation = $this->reservationService->createReservation($userId, $request->book_id);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Book reserved successfully',
                    'data' => $reservation
                ], 201);
            }

            return redirect()->route('reservations.index')
                ->with('success', 'Book reserved successfully');
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 400);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Cancel a reservation
     */
    public function destroy(Request $request, $id)
    {
        try {
            $reservation = $this->reservationService->cancelReservation($id);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Reservation cancelled successfully',
                    'data' => $reservation
                ]);
            }

            return redirect()->route('reservations.index')
                ->with('success', 'Reservation cancelled successfully');
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 400);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Get reservation queue for a book
     */
    public function queue(Request $request, $bookId)
    {
        try {
            $queue = $this->reservationService->getBookReservationQueue($bookId);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $queue
                ]);
            }

            return view('reservations.queue', compact('queue'));
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Get reservation statistics (admin only)
     */
    public function statistics(Request $request)
    {
        try {
            $statistics = $this->reservationService->getReservationStatistics();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $statistics
                ]);
            }

            return view('reservations.statistics', compact('statistics'));
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);
            }

            return back()->with('error', $e->getMessage());
        }
    }
}
