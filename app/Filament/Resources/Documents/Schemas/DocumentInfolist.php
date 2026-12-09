<?php

namespace App\Filament\Resources\Documents\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DocumentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_documents_info'))
                    ->icon('heroicon-o-user')
                    ->columns(['default' => 1, 'sm' => 3])
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('name')
                            ->label(fn () => __('admin.job_seeker'))
                            ->default(fn ($record) => $record->phone ?? '-'),
                        TextEntry::make('phone')
                            ->label(fn () => __('admin.phone'))
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr'])
                            ->placeholder('-'),
                        TextEntry::make('candidateProfile.status')
                            ->label(fn () => __('admin.profile_status'))
                            ->badge()
                            ->color(fn ($state): string => match ($state) {
                                'approved' => 'success',
                                'pending'  => 'warning',
                                'rejected' => 'danger',
                                default    => 'gray',
                            })
                            ->formatStateUsing(fn ($state): string => match ($state) {
                                'approved' => __('admin.status_approved'),
                                'pending'  => __('admin.status_pending'),
                                'rejected' => __('admin.status_rejected'),
                                default    => $state ?? __('admin.status_not_set'),
                            })
                            ->suffixAction(
                                Action::make('changeCandidateStatus')
                                    ->label(fn () => __('admin.change_candidate_status'))
                                    ->icon('heroicon-o-pencil-square')
                                    ->color('primary')
                                    ->form([
                                        Select::make('status')
                                            ->label(fn () => __('admin.new_candidate_status'))
                                            ->options([
                                                'approved' => __('admin.status_approved'),
                                                'pending'  => __('admin.status_pending'),
                                                'rejected' => __('admin.status_rejected'),
                                            ])
                                            ->default(fn ($record) => $record->candidateProfile?->status ?? 'pending')
                                            ->required()
                                            ->reactive(),
                                        TextInput::make('rejection_reason')
                                            ->label(fn () => __('admin.rejection_reason'))
                                            ->visible(fn ($get) => $get('status') === 'rejected')
                                            ->required(fn ($get) => $get('status') === 'rejected'),
                                    ])
                                    ->action(function ($record, array $data) {
                                        if ($record->candidateProfile) {
                                            $record->candidateProfile->update([
                                                'status'           => $data['status'],
                                                'rejection_reason' => $data['status'] === 'rejected' ? ($data['rejection_reason'] ?? __('admin.status_rejected')) : null,
                                            ]);

                                            Notification::make()
                                                ->title(__('admin.candidate_status_updated_msg'))
                                                ->success()
                                                ->send();
                                        }
                                    })
                            ),
                    ]),

                Section::make(fn () => __('admin.sec_intro_video'))
                    ->icon('heroicon-o-video-camera')
                    ->columns(['default' => 1, 'sm' => 3])
                    ->columnSpanFull()
                    ->visible(fn ($record) => $record?->video !== null)
                    ->schema([
                        TextEntry::make('video.status')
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
                                            ->default(fn ($record) => $record->video?->status ?? 'pending')
                                            ->required()
                                            ->reactive(),
                                        TextInput::make('rejection_reason')
                                            ->label(fn () => __('admin.rejection_reason'))
                                            ->visible(fn ($get) => $get('status') === 'rejected')
                                            ->required(fn ($get) => $get('status') === 'rejected'),
                                    ])
                                    ->action(function ($record, array $data) {
                                        if ($record->video) {
                                            $record->video->update([
                                                'status'           => $data['status'],
                                                'rejection_reason' => $data['status'] === 'rejected' ? ($data['rejection_reason'] ?? __('admin.status_rejected')) : null,
                                            ]);

                                            Notification::make()
                                                ->title(__('admin.video_updated_msg'))
                                                ->success()
                                                ->send();
                                        }
                                    })
                            ),
                        TextEntry::make('video.duration_seconds')
                            ->label(fn () => __('admin.video_duration'))
                            ->suffix(fn () => __('admin.seconds_suffix'))
                            ->placeholder('-'),
                        TextEntry::make('video.file_size_mb')
                            ->label(fn () => __('admin.video_size'))
                            ->suffix(' MB')
                            ->placeholder('-'),
                        TextEntry::make('video.rejection_reason')
                            ->label(fn () => __('admin.rejection_reason'))
                            ->placeholder(fn () => __('admin.no_rejection_reason'))
                            ->visible(fn ($record) => $record->video?->status === 'rejected')
                            ->columnSpanFull(),
                        ViewEntry::make('video_player')
                            ->label(fn () => __('admin.preview_video'))
                            ->view('filament.resources.documents.video-player')
                            ->columnSpanFull(),
                    ]),

                Section::make(fn () => __('admin.sec_documents_list'))
                    ->icon('heroicon-o-document-text')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('documents')
                            ->label(fn () => __('admin.uploaded_documents'))
                            ->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextEntry::make('document_type')
                                    ->label(fn () => __('admin.document_type'))
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'cv'             => 'success',
                                        'national_id'    => 'info',
                                        'passport'       => 'warning',
                                        'personal_photo' => 'purple',
                                        default          => 'gray',
                                    })
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'cv'             => __('admin.doc_cv'),
                                        'national_id'    => __('admin.doc_national_id'),
                                        'passport'       => __('admin.doc_passport'),
                                        'personal_photo' => __('admin.doc_personal_photo'),
                                        default          => $state,
                                    }),

                                TextEntry::make('is_approved')
                                    ->label(fn () => __('admin.status'))
                                    ->badge()
                                    ->state(fn ($record) => $record->is_approved
                                        ? 'approved'
                                        : ($record->rejection_reason ? 'rejected' : 'pending'))
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'approved' => __('admin.status_approved'),
                                        'rejected' => __('admin.status_rejected'),
                                        default    => __('admin.status_pending'),
                                    })
                                    ->color(fn (string $state): string => match ($state) {
                                        'approved' => 'success',
                                        'rejected' => 'danger',
                                        default    => 'warning',
                                    })
                                    ->suffixAction(
                                        Action::make('changeDocumentStatus')
                                            ->label(fn () => __('admin.change_document_status'))
                                            ->icon('heroicon-o-pencil-square')
                                            ->color('primary')
                                            ->form([
                                                Select::make('status')
                                                    ->label(fn () => __('admin.new_document_status'))
                                                    ->options([
                                                        'approved' => __('admin.status_approved'),
                                                        'pending'  => __('admin.status_pending'),
                                                        'rejected' => __('admin.status_rejected'),
                                                    ])
                                                    ->default(fn ($record) => $record->is_approved ? 'approved' : ($record->rejection_reason ? 'rejected' : 'pending'))
                                                    ->required()
                                                    ->reactive(),
                                                TextInput::make('rejection_reason')
                                                    ->label(fn () => __('admin.rejection_reason'))
                                                    ->visible(fn ($get) => $get('status') === 'rejected')
                                                    ->required(fn ($get) => $get('status') === 'rejected'),
                                            ])
                                            ->action(function ($record, array $data) {
                                                $isApproved = $data['status'] === 'approved';
                                                $rejectionReason = $data['status'] === 'rejected' ? ($data['rejection_reason'] ?? __('admin.status_rejected')) : null;

                                                $record->update([
                                                    'is_approved'      => $isApproved,
                                                    'rejection_reason' => $rejectionReason,
                                                ]);

                                                Notification::make()
                                                    ->title(__('admin.document_status_updated_msg'))
                                                    ->success()
                                                    ->send();
                                            })
                                    ),

                                ViewEntry::make('file_preview')
                                    ->label(fn () => __('admin.file_preview'))
                                    ->view('filament.resources.documents.document-file-preview')
                                    ->columnSpanFull(),

                                TextEntry::make('rejection_reason')
                                    ->label(fn () => __('admin.rejection_reason'))
                                    ->placeholder(fn () => __('admin.no_rejection_reason'))
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}
