<?php

namespace App\Filament\Widgets;

use App\Models\Book;
use App\Models\BookUser;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalBooks = Book::count();
        $availableBooks = Book::where('available_copies', '>', 0)->count();
        $activeLoans = BookUser::whereNull('returned_at')->count();
        $overdueLoans = BookUser::whereNull('returned_at')
            ->where('due_date', '<', now())
            ->count();

        return [
            Stat::make('Total Books', number_format($totalBooks))
                ->description($availableBooks . ' currently available')
                ->descriptionIcon('heroicon-m-book-open')
                ->color('success'),

            Stat::make('Active Loans', number_format($activeLoans))
                ->description($overdueLoans > 0 ? $overdueLoans . ' overdue' : 'All on time')
                ->descriptionIcon($overdueLoans > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($overdueLoans > 0 ? 'danger' : 'success'),

            Stat::make('Total Users', number_format(User::count()))
                ->description('Registered members')
                ->descriptionIcon('heroicon-m-users')
                ->color('info'),
        ];
    }
}
