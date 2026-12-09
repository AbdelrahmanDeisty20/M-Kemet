<?php

namespace App\Filament\Resources\Videos\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class VideoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_video_owner'))
                    ->icon('heroicon-o-user')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        Select::make('user_id')
                            ->label(fn () => __('admin.job_seeker'))
                            ->relationship('user', 'name', modifyQueryUsing: fn ($query) => $query->select(['id', 'name', 'phone']))
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->name ?: ($record->phone ?: __('admin.user_fallback', ['id' => $record->id])))
                            ->searchable(['name', 'phone'])
                            ->preload()
                            ->required(),
                        TextInput::make('video_path')
                            ->label(fn () => __('admin.video_path'))
                            ->extraAttributes(['dir' => 'ltr'])
                            ->required(),
                    ]),

                Section::make(fn () => __('admin.sec_video_status'))
                    ->icon('heroicon-o-check-badge')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        Select::make('status')
                            ->label(fn () => __('admin.video_status'))
                            ->options([
                                'pending'  => __('admin.status_pending'),
                                'approved' => __('admin.status_approved'),
                                'rejected' => __('admin.status_rejected'),
                            ])
                            ->default('pending')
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
