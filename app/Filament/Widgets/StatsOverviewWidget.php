<?php

namespace App\Filament\Widgets;

use App\Models\Application;
use App\Models\Company;
use App\Models\Document;
use App\Models\UserProfile;
use App\Models\Video;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalCandidates = UserProfile::count();
        $pendingCandidates = UserProfile::where('status', 'pending')->count();

        $totalCompanies = Company::count();
        $pendingCompanies = Company::where('status', 'pending')->count();

        $totalVideos = Video::count();
        $pendingVideos = Video::where('status', 'pending')->count();
        $totalDocuments = Document::count();

        $totalApplications = Application::count();

        return [
            Stat::make(__('admin.widget_total_candidates'), number_format($totalCandidates))
                ->description($pendingCandidates > 0
                    ? __('admin.widget_pending_candidates', ['count' => $pendingCandidates])
                    : __('admin.widget_all_candidates_ok'))
                ->descriptionIcon('heroicon-m-user-group')
                ->color($pendingCandidates > 0 ? 'warning' : 'success')
                ->chart([5, 8, 12, 18, 25, $totalCandidates]),

            Stat::make(__('admin.widget_total_companies'), number_format($totalCompanies))
                ->description($pendingCompanies > 0
                    ? __('admin.widget_pending_companies', ['count' => $pendingCompanies])
                    : __('admin.widget_companies_active'))
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color($pendingCompanies > 0 ? 'amber' : 'info')
                ->chart([2, 4, 6, 10, 15, $totalCompanies]),

            Stat::make(__('admin.widget_docs_and_videos'), number_format($totalDocuments + $totalVideos))
                ->description($pendingVideos > 0
                    ? __('admin.widget_pending_videos', ['count' => $pendingVideos])
                    : __('admin.widget_docs_videos_summary', ['videos' => $totalVideos, 'docs' => $totalDocuments]))
                ->descriptionIcon('heroicon-m-video-camera')
                ->color($pendingVideos > 0 ? 'danger' : 'primary')
                ->chart([3, 7, 14, 20, 28, $totalDocuments + $totalVideos]),

            Stat::make(__('admin.widget_total_applications'), number_format($totalApplications))
                ->description(__('admin.widget_applications_desc'))
                ->descriptionIcon('heroicon-m-briefcase')
                ->color('emerald')
                ->chart([1, 5, 9, 15, 22, $totalApplications]),
        ];
    }
}
