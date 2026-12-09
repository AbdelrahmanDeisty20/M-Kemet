<?php

namespace App\Filament\Widgets;

use App\Models\UserProfile;
use Filament\Widgets\ChartWidget;

class CandidateStatusChartWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    public function getHeading(): ?string
    {
        return __('admin.widget_candidates_status_heading');
    }

    public function getDescription(): ?string
    {
        return __('admin.widget_candidates_status_desc');
    }

    protected function getData(): array
    {
        $approved = UserProfile::where('status', 'approved')->count();
        $pending = UserProfile::where('status', 'pending')->count();
        $rejected = UserProfile::where('status', 'rejected')->count();

        return [
            'datasets' => [
                [
                    'label' => __('admin.widget_status_label'),
                    'data'  => [$approved, $pending, $rejected],
                    'backgroundColor' => [
                        '#10b981',
                        '#60a5fa',
                        '#f43f5e',
                    ],
                ],
            ],
            'labels' => [
                __('admin.status_approved') . " ({$approved})",
                __('admin.status_pending') . " ({$pending})",
                __('admin.status_rejected') . " ({$rejected})",
            ],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
