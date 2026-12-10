<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Models\Company;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_company_identity'))
                    ->description(fn () => __('admin.sec_company_identity_desc'))
                    ->icon('heroicon-o-building-office')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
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
                    ->columnSpanFull()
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

                Section::make(fn () => __('admin.sec_company_login_account'))
                    ->description(fn () => __('admin.sec_company_login_account_desc'))
                    ->icon('heroicon-o-key')
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('user_name')
                            ->label(fn () => __('admin.responsible_person_name'))
                            ->placeholder(fn () => __('admin.company_name'))
                            ->maxLength(255),
                        TextInput::make('user_phone')
                            ->label(fn () => __('admin.phone'))
                            ->tel()
                            ->nullable()
                            ->extraAttributes(['dir' => 'ltr'])
                            ->required(fn (?Company $record, Get $get, string $operation): bool => ($operation === 'create' || filled($record?->user_id)) && blank($get('user_email')))
                            ->rule(fn (?Company $record) => Rule::unique('users', 'phone')->ignore($record?->user_id))
                            ->maxLength(20),
                        TextInput::make('user_email')
                            ->label(fn () => __('admin.email'))
                            ->email()
                            ->nullable()
                            ->extraAttributes(['dir' => 'ltr'])
                            ->required(fn (?Company $record, Get $get, string $operation): bool => ($operation === 'create' || filled($record?->user_id)) && blank($get('user_phone')))
                            ->rule(fn (?Company $record) => Rule::unique('users', 'email')->ignore($record?->user_id))
                            ->maxLength(255),
                        TextInput::make('user_password')
                            ->label(fn () => __('admin.password'))
                            ->password()
                            ->revealable()
                            ->nullable()
                            ->minLength(6)
                            ->maxLength(255)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->helperText(fn (string $operation): string => $operation === 'create'
                                ? __('admin.password_company_create_helper')
                                : __('admin.password_edit_helper')),
                    ]),
            ]);
    }
}
