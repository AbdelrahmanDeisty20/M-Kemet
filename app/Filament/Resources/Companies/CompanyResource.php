<?php

namespace App\Filament\Resources\Companies;

use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Resources\Companies\Pages\ViewCompany;
use App\Filament\Resources\Companies\RelationManagers\ApplicationsRelationManager;
use App\Filament\Resources\Companies\Schemas\CompanyForm;
use App\Filament\Resources\Companies\Schemas\CompanyInfolist;
use App\Filament\Resources\Companies\Tables\CompaniesTable;
use App\Models\AppNotification;
use App\Models\Bookmark;
use App\Models\Company;
use App\Models\Otp;
use App\Models\RefreshToken;
use App\Models\UserFcmToken;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'company_name';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_user_management');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.companies');
    }

    public static function getModelLabel(): string
    {
        return __('admin.company');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.companies');
    }

    public static function form(Schema $schema): Schema
    {
        return CompanyForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CompanyInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompaniesTable::configure($table);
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
            'index' => ListCompanies::route('/'),
            'create' => CreateCompany::route('/create'),
            'view' => ViewCompany::route('/{record}'),
            'edit' => EditCompany::route('/{record}/edit'),
        ];
    }

    /**
     * Delete a company along with its applications, documents, and linked company user account.
     */
    public static function deleteCompanyCompletely(Company $company): void
    {
        DB::transaction(function () use ($company): void {
            $company->loadMissing(['user', 'documents', 'applications']);
            $user = $company->user;

            foreach ($company->documents as $doc) {
                if ($doc->file_path) {
                    Storage::disk('private')->delete($doc->file_path);
                    Storage::disk('public')->delete($doc->file_path);
                }
                $doc->delete();
            }

            foreach ($company->applications as $application) {
                $application->statusHistory()->delete();
                $application->delete();
            }

            $company->delete();

            if ($user && $user->user_type === 'company' && !$user->profile()->exists()) {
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
