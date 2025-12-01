<?php
namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use App\Filament\Widgets\LibraryStats;
use App\Filament\Widgets\BorrowOverview;
use App\Filament\Widgets\FineStats;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    public function getColumns(): int | string | array
    {
        return [
            'default' => 1,
            'md' => 2, 
            'xl' => 3, 
        ];
    }
    
    public function getWidgets(): array
    {
        return [
            LibraryStats::class, 
            BorrowOverview::class,
            FineStats::class,
        ];
    }
}