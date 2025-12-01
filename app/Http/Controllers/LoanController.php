<?php

namespace App\Http\Controllers;

use App\Services\LoanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class LoanController extends Controller
{
    protected $loanService;

    public function __construct(LoanService $loanService)
    {
        $this->loanService = $loanService;
        $this->middleware('auth');
    }

    /**
     * Get user's active loans
     */
    public function index(Request $request)
    {
        try {
            $userId = $request->user_id ?? Auth::id();
            $loans = $this->loanService->getUserActiveLoans($userId);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $loans
                ]);
            }

            return view('loans.index', compact('loans'));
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
     * Borrow a book
     */
    public function borrow(Request $request)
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
            $loan = $this->loanService->borrowBook($userId, $request->book_id);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Book borrowed successfully',
                    'data' => $loan
                ], 201);
            }

            return redirect()->route('loans.index')
                ->with('success', 'Book borrowed successfully');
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
     * Return a book
     */
    public function return(Request $request, $loanId)
    {
        try {
            $loan = $this->loanService->returnBook($loanId);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Book returned successfully',
                    'data' => $loan
                ]);
            }

            return redirect()->route('loans.index')
                ->with('success', 'Book returned successfully');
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
     * Renew a loan
     */
    public function renew(Request $request, $loanId)
    {
        try {
            $loan = $this->loanService->renewLoan($loanId);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Loan renewed successfully',
                    'data' => $loan
                ]);
            }

            return redirect()->route('loans.index')
                ->with('success', 'Loan renewed successfully');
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
     * Get loan history
     */
    public function history(Request $request)
    {
        try {
            $userId = $request->user_id ?? Auth::id();
            $loans = $this->loanService->getUserLoanHistory($userId);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $loans
                ]);
            }

            return view('loans.history', compact('loans'));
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
     * Get overdue loans (admin only)
     */
    public function overdue(Request $request)
    {
        try {
            $loans = $this->loanService->getOverdueLoans();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $loans
                ]);
            }

            return view('loans.overdue', compact('loans'));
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
     * Get loan statistics (admin only)
     */
    public function statistics(Request $request)
    {
        try {
            $statistics = $this->loanService->getLoanStatistics();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $statistics
                ]);
            }

            return view('loans.statistics', compact('statistics'));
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
