<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CompanyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'md' => 2])
                    ->columnSpanFull()
                    ->schema([
                        Section::make(fn () => __('admin.sec_company_info'))
                            ->description(fn () => __('admin.sec_company_info_desc'))
                            ->icon('heroicon-o-building-office')
                            ->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextEntry::make('company_name')
                                    ->label(fn () => __('admin.company_name'))
                                    ->weight('bold'),
                                TextEntry::make('industry')
                                    ->label(fn () => __('admin.industry'))
                                    ->badge()
                                    ->color('gray')
                                    ->placeholder('-'),
                            ]),

                        Section::make(fn () => __('admin.sec_company_job_offer'))
                            ->description(fn () => __('admin.sec_company_job_offer_desc'))
                            ->icon('heroicon-o-briefcase')
                            ->columns(['default' => 1, 'sm' => 3])
                            ->schema([
                                TextEntry::make('profession.title')
                                    ->label(fn () => __('admin.field_profession'))
                                    ->badge()
                                    ->color('info')
                                    ->placeholder('-'),
                                TextEntry::make('salary')
                                    ->label(fn () => __('admin.salary'))
                                    ->numeric()
                                    ->badge()
                                    ->color('success')
                                    ->placeholder('-'),
                                TextEntry::make('age')
                                    ->label(fn () => __('admin.age'))
                                    ->badge()
                                    ->color('warning')
                                    ->placeholder('-'),
                            ]),

                        Section::make(fn () => __('admin.sec_company_location'))
                            ->description(fn () => __('admin.sec_company_location_desc'))
                            ->icon('heroicon-o-map-pin')
                            ->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextEntry::make('country.name')
                                    ->label(fn () => __('admin.field_country'))
                                    ->badge()
                                    ->color('primary')
                                    ->placeholder('-'),
                                TextEntry::make('city')
                                    ->label(fn () => __('admin.city'))
                                    ->placeholder('-'),
                                TextEntry::make('address')
                                    ->label(fn () => __('admin.address'))
                                    ->placeholder('-')
                                    ->columnSpanFull(),
                            ]),

                        Section::make(fn () => __('admin.sec_company_account_summary'))
                            ->description(fn () => __('admin.sec_company_account_summary_desc'))
                            ->icon('heroicon-o-chart-bar')
                            ->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextEntry::make('user.name')
                                    ->label(fn () => __('admin.responsible_user'))
                                    ->visible(fn ($record): bool => filled($record->user_id))
                                    ->placeholder('-'),
                                TextEntry::make('user.phone')
                                    ->label(fn () => __('admin.phone'))
                                    ->copyable()
                                    ->extraAttributes(['dir' => 'ltr'])
                                    ->visible(fn ($record): bool => filled($record->user_id))
                                    ->placeholder('-'),
                                TextEntry::make('user.email')
                                    ->label(fn () => __('admin.email'))
                                    ->copyable()
                                    ->extraAttributes(['dir' => 'ltr'])
                                    ->visible(fn ($record): bool => filled($record->user_id))
                                    ->placeholder('-'),
                                TextEntry::make('candidate_applications_count')
                                    ->label(fn () => __('admin.candidate_submitted_requests'))
                                    ->state(fn ($record) => $record->applications()->where('initiated_by', 'candidate')->count())
                                    ->badge()
                                    ->color('info'),
                                TextEntry::make('applications_count')
                                    ->label(fn () => __('admin.applications_count'))
                                    ->state(fn ($record) => $record->applications()->count())
                                    ->badge()
                                    ->color('success'),
                                TextEntry::make('created_at')
                                    ->label(fn () => __('admin.added_at'))
                                    ->since()
                                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i:s')),
                            ]),
                    ]),
            ]);
    }
}
