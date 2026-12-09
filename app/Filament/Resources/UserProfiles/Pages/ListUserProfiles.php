<?php

namespace App\Filament\Resources\UserProfiles\Pages;

use App\Filament\Resources\UserProfiles\UserProfileResource;
use App\Models\UserProfile;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUserProfiles extends ListRecords
{
    protected static string $resource = UserProfileResource::class;

    public function getSubheading(): ?string
    {
        return __('admin.sub_candidates_list');
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make(fn () => __('admin.tab_all')),
            'approved' => Tab::make(fn () => __('admin.status_approved'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'approved')),
            'pending' => Tab::make(fn () => __('admin.status_pending'))
                ->badge(function (): ?string {
                    $count = UserProfile::where('status', 'pending')->count();

                    return $count > 0 ? (string) $count : null;
                })
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pending')),
            'rejected' => Tab::make(fn () => __('admin.status_rejected'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'rejected')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
