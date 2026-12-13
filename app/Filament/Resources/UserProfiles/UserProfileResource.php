<?php

namespace App\Filament\Resources\UserProfiles;

use App\Filament\Resources\Documents\DocumentResource;
use App\Filament\Resources\UserProfiles\Pages\CreateUserProfile;
use App\Filament\Resources\UserProfiles\Pages\EditUserProfile;
use App\Filament\Resources\UserProfiles\Pages\ListUserProfiles;
use App\Filament\Resources\UserProfiles\Pages\ViewUserProfile;
use App\Filament\Resources\UserProfiles\RelationManagers\ApplicationsRelationManager;
use App\Filament\Resources\UserProfiles\Schemas\UserProfileForm;
use App\Filament\Resources\UserProfiles\Schemas\UserProfileInfolist;
use App\Filament\Resources\UserProfiles\Tables\UserProfilesTable;
use App\Models\AppNotification;
use App\Models\Bookmark;
use App\Models\Otp;
use App\Models\RefreshToken;
use App\Models\UserFcmToken;
use App\Models\UserProfile;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class UserProfileResource extends Resource
{
    protected static ?string $model = UserProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'id';

    public static function getRecordTitle(?object $record): string | \Illuminate\Contracts\Support\Htmlable | null
    {
        if (! $record instanceof UserProfile) {
            return parent::getRecordTitle($record);
        }

        return $record->user?->name
            ?: ($record->user?->phone ?: __('admin.profile_fallback', ['id' => $record->id]));
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_user_management');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = UserProfile::where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.candidates');
    }

    public static function getModelLabel(): string
    {
        return __('admin.candidate');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.candidates');
    }

    public static function form(Schema $schema): Schema
    {
        return UserProfileForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserProfileInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UserProfilesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ApplicationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUserProfiles::route('/'),
            'create' => CreateUserProfile::route('/create'),
            'view' => ViewUserProfile::route('/{record}'),
            'edit' => EditUserProfile::route('/{record}/edit'),
        ];
    }

    /**
     * Delete a candidate profile along with all associated files, applications, notifications, and account records.
     */
    public static function deleteCandidateCompletely(UserProfile $profile): void
    {
        DB::transaction(function () use ($profile): void {
            $profile->loadMissing(['user.documents', 'user.video', 'documents', 'video', 'applications']);
            $user = $profile->user;

            $documents = $user?->documents ?? $profile->documents;
            foreach ($documents as $doc) {
                DocumentResource::deleteSingleDocument($doc);
            }

            $video = $user?->video ?? $profile->video;
            if ($video) {
                DocumentResource::deleteSingleVideo($video);
            }

            $profile->targetCountries()->detach();
            $profile->professions()->detach();

            foreach ($profile->applications as $application) {
                $application->statusHistory()->delete();
                $application->delete();
            }

            $profile->delete();

            if ($user && $user->user_type !== 'admin' && !$user->company()->exists()) {
                Bookmark::where('user_id', $user->id)
                    ->orWhere('candidate_id', $user->id)
                    ->delete();
                AppNotification::where('user_id', $user->id)->delete();
                $user->notifications()->delete();
                $user->tokens()->delete();
                RefreshToken::where('user_id', $user->id)->delete();
                Otp::where('user_id', $user->id)->delete();
                UserFcmToken::where('user_id', $user->id)->delete();
                $user->countries()->detach();
                $user->roles()->detach();
                $user->permissions()->detach();
                $user->delete();
            }
        });
    }
}
