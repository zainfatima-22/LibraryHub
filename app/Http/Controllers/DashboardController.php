<?php

namespace App\Http\Controllers;

use App\Services\LoanService;
use App\Services\ReservationService;
use App\Services\FineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    protected $loanService;
    protected $reservationService;
    protected $fineService;

    public function __construct(
        LoanService $loanService,
        ReservationService $reservationService,
        FineService $fineService
    ) {
        $this->loanService = $loanService;
        $this->reservationService = $reservationService;
        $this->fineService = $fineService;
    }

    public function index(Request $request)
    {
        $userId = Auth::id();

        $activeLoans = $this->loanService->getUserActiveLoans($userId);
        $reservations = $this->reservationService->getUserReservations($userId, 'pending');
        $totalFines = $this->fineService->getTotalUnpaidFines($userId);

        $activeLoansCount = $activeLoans->count();
        $reservationsCount = $reservations->count();
        $totalBooksRead = $this->loanService->getUserLoanHistory($userId)->total();

        return view('dashboard.index', compact(
            'activeLoans',
            'reservations',
            'totalFines',
            'activeLoansCount',
            'reservationsCount',
            'totalBooksRead'
        ));
    }
}
