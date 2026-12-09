<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Group::make([
                            Section::make(fn () => __('admin.sec_company_identity'))
                                ->description(fn () => __('admin.sec_company_identity_desc'))
                                ->icon('heroicon-o-building-office')
                                ->columns(['default' => 1, 'sm' => 2])
                                ->schema([
                                    TextInput::make('company_name')
                                        ->label(fn () => __('admin.company_name'))
                                        ->required()
                                        ->maxLength(255),
                                    TextInput::make('industry')
                                        ->label(fn () => __('admin.industry'))
                                        ->maxLength(255),
                                    Select::make('country_id')
                                        ->label(fn () => __('admin.field_country'))
                                        ->relationship(
                                            'country',
                                            fn () => app()->getLocale() === 'en' ? 'name_en' : 'name_ar'
                                        )
                                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                                        ->searchable(['name_ar', 'name_en'])
                                        ->preload()
                                        ->nullable(),
                                    TextInput::make('city')
                                        ->label(fn () => __('admin.city'))
                                        ->maxLength(255),
                                    TextInput::make('address')
                                        ->label(fn () => __('admin.address'))
                                        ->maxLength(500)
                                        ->columnSpanFull(),
                                ]),

                            Section::make(fn () => __('admin.sec_company_job_offer'))
                                ->description(fn () => __('admin.sec_company_job_offer_desc'))
                                ->icon('heroicon-o-briefcase')
                                ->columns(['default' => 1, 'sm' => 3])
                                ->schema([
                                    Select::make('profession_id')
                                        ->label(fn () => __('admin.field_profession'))
                                        ->relationship(
                                            'profession',
                                            fn () => app()->getLocale() === 'en' ? 'title_en' : 'title_ar'
                                        )
                                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->title)
                                        ->searchable(['title_ar', 'title_en'])
                                        ->preload()
                                        ->nullable(),
                                    TextInput::make('salary')
                                        ->label(fn () => __('admin.salary'))
                                        ->helperText(fn () => __('admin.salary_helper'))
                                        ->numeric()
                                        ->minValue(0)
                                        ->nullable(),
                                    TextInput::make('age')
                                        ->label(fn () => __('admin.age'))
                                        ->placeholder(fn () => __('admin.age_placeholder'))
                                        ->helperText(fn () => __('admin.age_helper'))
                                        ->maxLength(255)
                                        ->nullable(),
                                ]),
                        ])->columnSpan(['default' => 1, 'lg' => 2]),

                        Group::make([
                            Section::make(fn () => __('admin.sec_company_account'))
                                ->icon('heroicon-o-user-circle')
                                ->schema([
                                    Select::make('user_id')
                                        ->label(fn () => __('admin.responsible_user_optional'))
                                        ->relationship(
                                            'user',
                                            'name',
                                            modifyQueryUsing: fn (Builder $query) => $query
                                                ->where('user_type', 'company')
                                                ->select(['id', 'name', 'phone', 'user_type'])
                                        )
                                        ->getOptionLabelFromRecordUsing(
                                            fn ($record) => $record->name ?: ($record->phone ?: __('admin.user_fallback', ['id' => $record->id]))
                                        )
                                        ->searchable(['name', 'phone'])
                                        ->placeholder(fn () => __('admin.company_no_user_placeholder'))
                                        ->preload()
                                        ->nullable(),
                                    Callout::make(fn () => __('admin.company_no_user_callout'))
                                        ->info()
                                        ->icon('heroicon-o-information-circle'),
                                ]),
                        ])->columnSpan(['default' => 1, 'lg' => 1]),
                    ]),
            ]);
    }
}
