<?php

namespace App\Filament\Resources\Applications\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_application_details'))
                    ->icon('heroicon-o-briefcase')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        Select::make('company_id')
                            ->label(fn () => __('admin.company'))
                            ->relationship('company', 'company_name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabledOn('edit'),
                        Select::make('candidate_profile_id')
                            ->label(fn () => __('admin.job_seeker'))
                            ->relationship('candidateProfile', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->user?->name ?? __('admin.profile_fallback', ['id' => $record->id]))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabledOn('edit'),
                        Select::make('status')
                            ->label(fn () => __('admin.request_status'))
                            ->options([
                                'pending'   => __('admin.status_waiting'),
                                'accepted'  => __('admin.status_accepted'),
                                'rejected'  => __('admin.status_rejected'),
                                'completed' => __('admin.status_completed'),
                            ])
                            ->default('pending')
                            ->required(),
                        Textarea::make('notes')
                            ->label(fn () => __('admin.notes'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
