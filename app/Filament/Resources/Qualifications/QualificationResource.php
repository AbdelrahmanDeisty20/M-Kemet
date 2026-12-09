<?php

namespace App\Filament\Resources\Qualifications;

use App\Filament\Resources\Qualifications\Pages\CreateQualification;
use App\Filament\Resources\Qualifications\Pages\EditQualification;
use App\Filament\Resources\Qualifications\Pages\ListQualifications;
use App\Filament\Resources\Qualifications\Pages\ViewQualification;
use App\Filament\Resources\Qualifications\Schemas\QualificationForm;
use App\Filament\Resources\Qualifications\Schemas\QualificationInfolist;
use App\Filament\Resources\Qualifications\Tables\QualificationsTable;
use App\Models\Qualification;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class QualificationResource extends Resource
{
    protected static ?string $model = Qualification::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name_ar';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name_ar', 'name_en', 'code'];
    }

    public static function getRecordTitle(?object $record): string | \Illuminate\Contracts\Support\Htmlable | null
    {
        return $record?->name ?? parent::getRecordTitle($record);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Qualification::count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_data_references');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.qualifications');
    }

    public static function getModelLabel(): string
    {
        return __('admin.qualification');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.qualifications');
    }

    public static function form(Schema $schema): Schema
    {
        return QualificationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return QualificationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QualificationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQualifications::route('/'),
            'create' => CreateQualification::route('/create'),
            'view' => ViewQualification::route('/{record}'),
            'edit' => EditQualification::route('/{record}/edit'),
        ];
    }
}
