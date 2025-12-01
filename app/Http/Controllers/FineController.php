<?php

namespace App\Http\Controllers;

use App\Services\FineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FineController extends Controller
{
    protected $fineService;

    public function __construct(FineService $fineService)
    {
        $this->fineService = $fineService;
    }

    /**
     * Get user's fines
     */
    public function index(Request $request)
    {
        try {
            $userId = $request->user_id ?? Auth::id();
            $status = $request->status;
            $fines = $this->fineService->getUserFines($userId, $status);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $fines
                ]);
            }

            return view('fines.index', compact('fines'));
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
     * Get total unpaid fines
     */
    public function total(Request $request)
    {
        try {
            $userId = $request->user_id ?? Auth::id();
            $total = $this->fineService->getTotalUnpaidFines($userId);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => ['total' => $total]
                ]);
            }

            return view('fines.total', compact('total'));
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
     * Generate overdue fines (admin only)
     */
    public function generate(Request $request)
    {
        try {
            $result = $this->fineService->generateOverdueFines();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Fines generated successfully',
                    'data' => $result
                ]);
            }

            return back()->with('success', "Generated {$result['created']} new fines and updated {$result['updated']} existing fines");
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
     * Get fine statistics (admin only)
     */
    public function statistics(Request $request)
    {
        try {
            $statistics = $this->fineService->getFineStatistics();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $statistics
                ]);
            }

            return view('fines.statistics', compact('statistics'));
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
     * Waive a fine (admin only)
     */
    public function waive(Request $request, $id)
    {
        try {
            $fine = $this->fineService->waiveFine($id, $request->reason);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Fine waived successfully',
                    'data' => $fine
                ]);
            }

            return back()->with('success', 'Fine waived successfully');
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
