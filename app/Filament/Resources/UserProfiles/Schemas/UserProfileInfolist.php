<?php

namespace App\Filament\Resources\UserProfiles\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserProfileInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_user_info'))
                    ->icon('heroicon-o-user')
                    ->columns(['default' => 1, 'sm' => 3])
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('user.name')
                            ->label(fn () => __('admin.full_name'))
                            ->placeholder('-'),
                        TextEntry::make('user.email')
                            ->label(fn () => __('admin.email'))
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr'])
                            ->placeholder('-'),
                        TextEntry::make('user.phone')
                            ->label(fn () => __('admin.phone'))
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr'])
                            ->placeholder('-'),
                        TextEntry::make('birth_date')
                            ->label(fn () => __('admin.birth_date'))
                            ->date('Y-m-d')
                            ->extraAttributes(['dir' => 'ltr'])
                            ->placeholder('-'),
                        TextEntry::make('genderRelation.name')
                            ->label(fn () => __('admin.gender'))
                            ->badge()
                            ->color('info')
                            ->placeholder('-'),
                        TextEntry::make('currentCountry.name')
                            ->label(fn () => __('admin.current_country'))
                            ->placeholder('-'),
                    ]),

                Section::make(fn () => __('admin.sec_professional_info'))
                    ->icon('heroicon-o-briefcase')
                    ->columns(['default' => 1, 'sm' => 3])
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('qualificationRelation.name')
                            ->label(fn () => __('admin.field_qualification'))
                            ->badge()
                            ->color('primary')
                            ->placeholder('-'),
                        TextEntry::make('sub_specialization')
                            ->label(fn () => __('admin.sub_specialization'))
                            ->placeholder('-'),
                        TextEntry::make('profession.title')
                            ->label(fn () => __('admin.main_profession'))
                            ->badge()
                            ->color('info')
                            ->placeholder('-'),
                        TextEntry::make('professions.title')
                            ->label(fn () => __('admin.secondary_professions'))
                            ->badge()
                            ->color('gray')
                            ->placeholder('-'),
                        TextEntry::make('experience_years')
                            ->label(fn () => __('admin.experience_years'))
                            ->suffix(fn () => __('admin.years_suffix'))
                            ->placeholder('-'),
                        TextEntry::make('experienceLevel.name')
                            ->label(fn () => __('admin.experience_level'))
                            ->placeholder('-'),
                        TextEntry::make('expected_salary')
                            ->label(fn () => __('admin.expected_salary'))
                            ->numeric()
                            ->placeholder('-'),
                        IconEntry::make('willing_to_travel')
                            ->label(fn () => __('admin.willing_to_travel'))
                            ->boolean(),
                        TextEntry::make('targetCountries.name')
                            ->label(fn () => __('admin.target_countries'))
                            ->badge()
                            ->color('gray')
                            ->placeholder('-'),
                        TextEntry::make('skills')
                            ->label(fn () => __('admin.skills'))
                            ->badge()
                            ->color('info')
                            ->placeholder('-'),
                        TextEntry::make('languages')
                            ->label(fn () => __('admin.languages'))
                            ->badge()
                            ->color('success')
                            ->placeholder('-'),
                    ]),

                Section::make(fn () => __('admin.sec_intro_video'))
                    ->icon('heroicon-o-video-camera')
                    ->columns(['default' => 1, 'sm' => 3])
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('user.video.admin_stream_url')
                            ->label(fn () => __('admin.video_watch_link'))
                            ->url(fn ($record) => $record?->user?->video?->admin_stream_url, shouldOpenInNewTab: true)
                            ->placeholder(fn () => __('admin.video_no_upload')),
                        TextEntry::make('user.video.duration_seconds')
                            ->label(fn () => __('admin.video_duration'))
                            ->suffix(fn () => __('admin.seconds_suffix'))
                            ->placeholder('-'),
                        TextEntry::make('user.video.file_size_mb')
                            ->label(fn () => __('admin.video_size'))
                            ->suffix(' MB')
                            ->placeholder('-'),
                        TextEntry::make('user.video.status')
                            ->label(fn () => __('admin.video_status'))
                            ->badge()
                            ->color(fn ($state) => match ($state) {
                                'approved' => 'success',
                                'pending'  => 'warning',
                                'rejected' => 'danger',
                                default    => 'gray',
                            })
                            ->formatStateUsing(fn ($state) => match ($state) {
                                'approved' => __('admin.status_approved'),
                                'pending'  => __('admin.status_pending'),
                                'rejected' => __('admin.status_rejected'),
                                default    => __('admin.video_no_upload'),
                            }),
                        TextEntry::make('user.video.rejection_reason')
                            ->label(fn () => __('admin.rejection_reason'))
                            ->placeholder(fn () => __('admin.no_rejection_reason'))
                            ->visible(fn ($record) => $record?->user?->video?->status === 'rejected')
                            ->columnSpanFull(),
                    ]),

                Section::make(fn () => __('admin.sec_profile_status'))
                    ->icon('heroicon-o-document-text')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('summary')
                            ->label(fn () => __('admin.summary'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('status')
                            ->label(fn () => __('admin.profile_status'))
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'approved' => 'success',
                                'pending'  => 'warning',
                                'rejected' => 'danger',
                                default    => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'approved' => __('admin.status_approved'),
                                'pending'  => __('admin.status_pending'),
                                'rejected' => __('admin.status_rejected'),
                                default    => $state,
                            }),
                        TextEntry::make('rejection_reason')
                            ->label(fn () => __('admin.rejection_reason'))
                            ->placeholder(fn () => __('admin.no_rejection_reason'))
                            ->visible(fn ($record) => $record?->status === 'rejected')
                            ->columnSpanFull(),
                    ]),

                Section::make(fn () => __('admin.sec_system_info'))
                    ->icon('heroicon-o-clock')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        TextEntry::make('created_at')
                            ->label(fn () => __('admin.created_at'))
                            ->since()
                            ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i:s')),
                        TextEntry::make('updated_at')
                            ->label(fn () => __('admin.updated_at'))
                            ->since()
                            ->tooltip(fn ($record) => $record->updated_at?->format('Y-m-d H:i:s')),
                    ]),
            ]);
    }
}
