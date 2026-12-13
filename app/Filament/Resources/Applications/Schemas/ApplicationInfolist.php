<?php

namespace App\Filament\Resources\Applications\Schemas;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\UserProfiles\UserProfileResource;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ApplicationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_application_details'))
                    ->icon('heroicon-o-briefcase')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('code')
                            ->label(fn () => __('admin.request_code'))
                            ->badge()
                            ->color('warning')
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('initiated_by')
                            ->label(fn () => __('admin.initiated_by'))
                            ->badge()
                            ->default('company')
                            ->color(fn (?string $state): string => $state === 'candidate' ? 'info' : 'primary')
                            ->formatStateUsing(fn (?string $state): string => $state === 'candidate'
                                ? __('admin.initiated_by_candidate')
                                : __('admin.initiated_by_company')),
                        TextEntry::make('status')
                            ->label(fn () => __('admin.request_status'))
                            ->badge()
                            ->color(fn (?string $state): string => match ($state) {
                                'accepted'  => 'success',
                                'pending'   => 'warning',
                                'rejected'  => 'danger',
                                'completed' => 'info',
                                default     => 'gray',
                            })
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                'accepted'  => __('admin.status_accepted'),
                                'pending'   => __('admin.status_waiting'),
                                'rejected'  => __('admin.status_rejected'),
                                'completed' => __('admin.status_completed'),
                                default     => $state ?? '-',
                            }),
                        TextEntry::make('notes')
                            ->label(fn () => __('admin.notes'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('created_at')
                            ->label(fn () => __('admin.request_date'))
                            ->since()
                            ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i:s')),
                        TextEntry::make('updated_at')
                            ->label(fn () => __('admin.updated_at'))
                            ->since()
                            ->tooltip(fn ($record) => $record->updated_at?->format('Y-m-d H:i:s')),
                    ]),

                Section::make(fn () => __('admin.sec_application_parties'))
                    ->icon('heroicon-o-users')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('company.company_name')
                            ->label(fn () => __('admin.company'))
                            ->badge()
                            ->color('primary')
                            ->url(fn ($record): ?string => $record->company_id
                                ? CompanyResource::getUrl('view', ['record' => $record->company_id])
                                : null)
                            ->placeholder('-'),
                        TextEntry::make('company.user.phone')
                            ->label(fn () => __('admin.company') . ' · ' . __('admin.phone'))
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr'])
                            ->placeholder('-'),
                        TextEntry::make('candidateProfile.user.name')
                            ->label(fn () => __('admin.job_seeker'))
                            ->badge()
                            ->color('info')
                            ->url(fn ($record): ?string => $record->candidate_profile_id
                                ? UserProfileResource::getUrl('view', ['record' => $record->candidate_profile_id])
                                : null)
                            ->placeholder('-'),
                        TextEntry::make('candidateProfile.user.phone')
                            ->label(fn () => __('admin.job_seeker') . ' · ' . __('admin.phone'))
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr'])
                            ->placeholder('-'),
                    ]),

                Section::make(fn () => __('admin.sec_application_history'))
                    ->icon('heroicon-o-clock')
                    ->columnSpanFull()
                    ->visible(fn ($record) => $record->statusHistory()->exists())
                    ->schema([
                        RepeatableEntry::make('statusHistory')
                            ->label(fn () => __('admin.sec_application_history'))
                            ->hiddenLabel()
                            ->grid(['default' => 1, 'md' => 2])
                            ->columns(2)
                            ->schema([
                                TextEntry::make('status')
                                    ->label(fn () => __('admin.status'))
                                    ->badge()
                                    ->color(fn (?string $state): string => match ($state) {
                                        'accepted'  => 'success',
                                        'pending'   => 'warning',
                                        'rejected'  => 'danger',
                                        'completed' => 'info',
                                        default     => 'gray',
                                    })
                                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                                        'accepted'  => __('admin.status_accepted'),
                                        'pending'   => __('admin.status_waiting'),
                                        'rejected'  => __('admin.status_rejected'),
                                        'completed' => __('admin.status_completed'),
                                        default     => $state ?? '-',
                                    }),
                                TextEntry::make('changedBy.name')
                                    ->label(fn () => __('admin.changed_by'))
                                    ->placeholder('-'),
                                TextEntry::make('notes')
                                    ->label(fn () => __('admin.notes'))
                                    ->placeholder('-')
                                    ->columnSpanFull(),
                                TextEntry::make('created_at')
                                    ->label(fn () => __('admin.created_at'))
                                    ->since()
                                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i:s')),
                            ]),
                    ]),
            ]);
    }
}
