<?php

namespace App\Filament\Resources\UserProfiles\Pages;

use App\Filament\Resources\UserProfiles\UserProfileResource;
use App\Models\UserProfile;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditUserProfile extends EditRecord
{
    protected static string $resource = UserProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->color('gray')
                ->outlined(),
            DeleteAction::make()
                ->label(fn () => __('admin.delete_candidate_action'))
                ->modalHeading(fn () => __('admin.delete_candidate_heading'))
                ->modalDescription(fn () => __('admin.delete_candidate_desc'))
                ->successNotificationTitle(fn () => __('admin.candidate_deleted_success'))
                ->successRedirectUrl(fn () => UserProfileResource::getUrl('index'))
                ->using(function (UserProfile $record): bool {
                    UserProfileResource::deleteCandidateCompletely($record);

                    return true;
                }),
        ];
    }
}
