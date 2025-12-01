<?php

namespace App\Filament\Widgets;

use App\Models\BookUser;
use Filament\Widgets\LineChartWidget;
use Carbon\Carbon;

class BorrowOverview extends LineChartWidget
{
    protected static ?string $heading = 'Monthly Borrow Activity';
    protected static ?string $description = 'Books borrowed over the last 30 days, aggregated by day.';

    protected function getData(): array
    {
        $days = collect(range(1, 30))->map(function ($day) {
            $date = Carbon::now()->subDays(30 - $day)->toDateString();

            return [
                'date' => $date,
                'count' => BookUser::whereDate('borrowed_at', $date)->count(),
            ];
        });

        return [
            'datasets' => [
                [
                    'label' => 'Books Borrowed',
                    'data' => $days->pluck('count'),
                    'borderColor' => 'rgb(34, 197, 94)', 
                    'backgroundColor' => 'rgba(34, 197, 94, 0.1)', 
                    'tension' => 0.4, 
                ],
            ],
            'labels' => $days->pluck('date')->map(fn ($date) => Carbon::parse($date)->format('M j')),
        ];
    }
    
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'grid' => [
                        'display' => false, 
                    ],
                ],
            ],
            'plugins' => [
                'legend' => [
                    'display' => false, 
                ],
            ],
            'elements' => [
                'point' => [
                    'radius' => 0, 
                ],
            ],
        ];
    }
}