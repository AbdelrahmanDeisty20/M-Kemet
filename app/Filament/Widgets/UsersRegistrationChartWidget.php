<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class UsersRegistrationChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    public function getHeading(): ?string
    {
        return __('admin.widget_registrations_heading');
    }

    public function getDescription(): ?string
    {
        return __('admin.widget_registrations_desc');
    }

    protected function getData(): array
    {
        $months = collect();
        $candidateCounts = collect();
        $companyCounts = collect();

        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $monthName = $month->translatedFormat('M Y');
            $months->push($monthName);

            $candidateCount = User::where('user_type', 'candidate')
                ->whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->count();

            $companyCount = User::where('user_type', 'company')
                ->whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->count();

            $candidateCounts->push($candidateCount);
            $companyCounts->push($companyCount);
        }

        return [
            'datasets' => [
                [
                    'label'           => __('admin.candidates'),
                    'data'            => $candidateCounts->toArray(),
                    'borderColor'     => '#0ea5e9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.14)',
                    'fill'            => true,
                    'tension'         => 0.4,
                ],
                [
                    'label'           => __('admin.companies'),
                    'data'            => $companyCounts->toArray(),
                    'borderColor'     => '#6366f1',
                    'backgroundColor' => 'rgba(99, 102, 241, 0.12)',
                    'fill'            => true,
                    'tension'         => 0.4,
                ],
            ],
            'labels' => $months->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
