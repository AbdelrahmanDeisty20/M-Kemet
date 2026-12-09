<?php

namespace App\Filament\Resources\Videos\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VideoInfolist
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
                        TextEntry::make('user.name')
                            ->label(fn () => __('admin.full_name'))
                            ->placeholder('-'),
                        TextEntry::make('user.phone')
                            ->label(fn () => __('admin.phone'))
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr'])
                            ->placeholder('-'),
                    ]),

                Section::make(fn () => __('admin.sec_intro_video'))
                    ->icon('heroicon-o-video-camera')
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('video_player')
                            ->label(fn () => __('admin.play_video'))
                            ->view('filament.resources.documents.video-player')
                            ->columnSpanFull(),
                    ]),

                Section::make(fn () => __('admin.sec_video_status'))
                    ->icon('heroicon-o-check-badge')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('status')
                            ->label(fn () => __('admin.video_status'))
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
                            })
                            ->suffixAction(
                                Action::make('changeVideoStatus')
                                    ->label(fn () => __('admin.change_video_status'))
                                    ->icon('heroicon-o-pencil-square')
                                    ->color('warning')
                                    ->form([
                                        Select::make('status')
                                            ->label(fn () => __('admin.new_video_status'))
                                            ->options([
                                                'approved' => __('admin.status_approved'),
                                                'pending'  => __('admin.status_pending'),
                                                'rejected' => __('admin.status_rejected'),
                                            ])
                                            ->default(fn ($record) => $record->status ?? 'pending')
                                            ->required()
                                            ->reactive(),
                                        TextInput::make('rejection_reason')
                                            ->label(fn () => __('admin.rejection_reason'))
                                            ->visible(fn ($get) => $get('status') === 'rejected')
                                            ->required(fn ($get) => $get('status') === 'rejected'),
                                    ])
                                    ->action(function ($record, array $data) {
                                        $record->update([
                                            'status'           => $data['status'],
                                            'rejection_reason' => $data['status'] === 'rejected' ? ($data['rejection_reason'] ?? __('admin.status_rejected')) : null,
                                        ]);

                                        Notification::make()
                                            ->title(__('admin.video_updated_msg'))
                                            ->success()
                                            ->send();
                                    })
                            ),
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
