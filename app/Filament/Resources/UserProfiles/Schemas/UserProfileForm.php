<?php

namespace App\Filament\Resources\UserProfiles\Schemas;

use App\Models\UserProfile;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class UserProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_user_info'))
                    ->description(fn () => __('admin.sec_user_info_desc'))
                    ->icon('heroicon-o-user')
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('user_name')
                            ->label(fn () => __('admin.full_name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('user_phone')
                            ->label(fn () => __('admin.phone'))
                            ->tel()
                            ->nullable()
                            ->requiredWithout('user_email')
                            ->extraAttributes(['dir' => 'ltr'])
                            ->rule(fn (?UserProfile $record) => Rule::unique('users', 'phone')->ignore($record?->user_id))
                            ->maxLength(20),
                        TextInput::make('user_email')
                            ->label(fn () => __('admin.email'))
                            ->email()
                            ->nullable()
                            ->requiredWithout('user_phone')
                            ->extraAttributes(['dir' => 'ltr'])
                            ->rule(fn (?UserProfile $record) => Rule::unique('users', 'email')->ignore($record?->user_id))
                            ->maxLength(255),
                        TextInput::make('user_password')
                            ->label(fn () => __('admin.password'))
                            ->password()
                            ->revealable()
                            ->nullable()
                            ->minLength(6)
                            ->maxLength(255)
                            ->helperText(fn (string $operation): string => $operation === 'create'
                                ? __('admin.password_candidate_create_helper')
                                : __('admin.password_edit_helper')),
                        DatePicker::make('birth_date')
                            ->label(fn () => __('admin.birth_date')),
                        Select::make('gender_id')
                            ->label(fn () => __('admin.gender'))
                            ->relationship('genderRelation', fn () => app()->getLocale() === 'en' ? 'name_en' : 'name_ar')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                            ->preload(),
                        Select::make('current_country_id')
                            ->label(fn () => __('admin.current_country'))
                            ->relationship('currentCountry', fn () => app()->getLocale() === 'en' ? 'name_en' : 'name_ar')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                            ->searchable(['name_ar', 'name_en'])
                            ->preload(),
                    ]),

                Section::make(fn () => __('admin.sec_professional_info'))
                    ->description(fn () => __('admin.sec_professional_info_desc'))
                    ->icon('heroicon-o-briefcase')
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Select::make('qualification_id')
                            ->label(fn () => __('admin.field_qualification'))
                            ->relationship('qualificationRelation', fn () => app()->getLocale() === 'en' ? 'name_en' : 'name_ar')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                            ->searchable(['name_ar', 'name_en'])
                            ->preload(),
                        TextInput::make('sub_specialization')
                            ->label(fn () => __('admin.sub_specialization'))
                            ->maxLength(255),
                        Select::make('profession_id')
                            ->label(fn () => __('admin.main_profession'))
                            ->relationship('profession', fn () => app()->getLocale() === 'en' ? 'title_en' : 'title_ar')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->title)
                            ->searchable(['title_ar', 'title_en'])
                            ->preload(),
                        Select::make('professions')
                            ->label(fn () => __('admin.secondary_professions'))
                            ->relationship('professions', fn () => app()->getLocale() === 'en' ? 'title_en' : 'title_ar')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->title)
                            ->multiple()
                            ->searchable(['title_ar', 'title_en'])
                            ->preload(),
                        TextInput::make('experience_years')
                            ->label(fn () => __('admin.experience_years'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(50)
                            ->default(0),
                        Select::make('experience_level_id')
                            ->label(fn () => __('admin.experience_level'))
                            ->relationship('experienceLevel', fn () => app()->getLocale() === 'en' ? 'name_en' : 'name_ar')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                            ->preload(),
                        TextInput::make('expected_salary')
                            ->label(fn () => __('admin.expected_salary'))
                            ->numeric()
                            ->minValue(0),
                        Select::make('targetCountries')
                            ->label(fn () => __('admin.target_countries'))
                            ->relationship('targetCountries', fn () => app()->getLocale() === 'en' ? 'name_en' : 'name_ar')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                            ->multiple()
                            ->searchable(['name_ar', 'name_en'])
                            ->preload(),
                        Toggle::make('willing_to_travel')
                            ->label(fn () => __('admin.willing_to_travel'))
                            ->default(false),
                        TagsInput::make('skills')
                            ->label(fn () => __('admin.skills')),
                        TagsInput::make('languages')
                            ->label(fn () => __('admin.languages')),
                    ]),

                Section::make(fn () => __('admin.sec_profile_status'))
                    ->description(fn () => __('admin.sec_profile_status_desc'))
                    ->icon('heroicon-o-document-text')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        Textarea::make('summary')
                            ->label(fn () => __('admin.summary'))
                            ->rows(3)
                            ->columnSpanFull(),
                        Select::make('status')
                            ->label(fn () => __('admin.profile_status'))
                            ->options([
                                'pending'  => __('admin.status_pending'),
                                'approved' => __('admin.status_approved'),
                                'rejected' => __('admin.status_rejected'),
                            ])
                            ->default('pending')
                            ->helperText(fn (?UserProfile $record, string $operation): ?string => $operation === 'edit' && $record && ! $record->hasUploadedFiles()
                                ? __('admin.cannot_decide_without_files')
                                : null)
                            ->rule(fn (?UserProfile $record, string $operation): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record, $operation): void {
                                if (
                                    $operation === 'edit'
                                    && $record
                                    && ! $record->hasUploadedFiles()
                                    && in_array($value, ['approved', 'rejected'], true)
                                    && $value !== $record->status
                                ) {
                                    $fail($value === 'approved'
                                        ? __('admin.cannot_approve_without_files')
                                        : __('admin.cannot_reject_without_files'));
                                }
                            })
                            ->live()
                            ->required(),
                        Textarea::make('rejection_reason')
                            ->label(fn () => __('admin.rejection_reason'))
                            ->rows(2)
                            ->visible(fn (Get $get) => $get('status') === 'rejected')
                            ->required(fn (Get $get) => $get('status') === 'rejected')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
