<?php

namespace App\Filament\Resources\UserProfiles\Schemas;

use App\Models\Document;
use App\Models\UserProfile;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class UserProfileInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 2])
                    ->columnSpanFull()
                    ->schema([
                        Section::make(fn () => __('admin.sec_user_info'))
                            ->description(fn () => __('admin.sec_user_info_desc'))
                            ->icon('heroicon-o-user')
                            ->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextEntry::make('user.name')
                                    ->label(fn () => __('admin.full_name'))
                                    ->placeholder('-'),
                                TextEntry::make('user.phone')
                                    ->label(fn () => __('admin.phone'))
                                    ->copyable()
                                    ->extraAttributes(['dir' => 'ltr'])
                                    ->placeholder('-'),
                                TextEntry::make('user.email')
                                    ->label(fn () => __('admin.email'))
                                    ->copyable()
                                    ->extraAttributes(['dir' => 'ltr'])
                                    ->placeholder('-'),
                                TextEntry::make('birth_date')
                                    ->label(fn () => __('admin.birth_date'))
                                    ->date()
                                    ->placeholder('-'),
                                TextEntry::make('genderRelation.name')
                                    ->label(fn () => __('admin.gender'))
                                    ->placeholder('-'),
                                TextEntry::make('currentCountry.name')
                                    ->label(fn () => __('admin.current_country'))
                                    ->badge()
                                    ->color('gray')
                                    ->placeholder('-'),
                            ]),

                        Section::make(fn () => __('admin.sec_professional_info'))
                            ->description(fn () => __('admin.sec_professional_info_desc'))
                            ->icon('heroicon-o-briefcase')
                            ->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextEntry::make('profession.title')
                                    ->label(fn () => __('admin.main_profession'))
                                    ->badge()
                                    ->color('primary')
                                    ->placeholder('-'),
                                TextEntry::make('sub_specialization')
                                    ->label(fn () => __('admin.sub_specialization'))
                                    ->placeholder('-'),
                                TextEntry::make('qualificationRelation.name')
                                    ->label(fn () => __('admin.field_qualification'))
                                    ->badge()
                                    ->color('gray')
                                    ->placeholder('-'),
                                TextEntry::make('experience_years')
                                    ->label(fn () => __('admin.experience_years'))
                                    ->suffix(fn () => __('admin.years_suffix'))
                                    ->placeholder('0'),
                                TextEntry::make('experienceLevel.name')
                                    ->label(fn () => __('admin.experience_level'))
                                    ->placeholder('-'),
                                TextEntry::make('expected_salary')
                                    ->label(fn () => __('admin.expected_salary'))
                                    ->placeholder('-'),
                                IconEntry::make('willing_to_travel')
                                    ->label(fn () => __('admin.willing_to_travel'))
                                    ->boolean(),
                                TextEntry::make('professions.title')
                                    ->label(fn () => __('admin.secondary_professions'))
                                    ->badge()
                                    ->color('gray')
                                    ->placeholder('-'),
                            ]),

                        Section::make(fn () => __('admin.sec_skills_targets'))
                            ->description(fn () => __('admin.sec_skills_targets_desc'))
                            ->icon('heroicon-o-sparkles')
                            ->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextEntry::make('targetCountries.name')
                                    ->label(fn () => __('admin.target_countries'))
                                    ->badge()
                                    ->color('primary')
                                    ->placeholder('-'),
                                TextEntry::make('languages')
                                    ->label(fn () => __('admin.languages'))
                                    ->badge()
                                    ->color('gray')
                                    ->placeholder('-'),
                                TextEntry::make('skills')
                                    ->label(fn () => __('admin.skills'))
                                    ->badge()
                                    ->color('info')
                                    ->placeholder('-')
                                    ->columnSpanFull(),
                                TextEntry::make('summary')
                                    ->label(fn () => __('admin.summary'))
                                    ->placeholder('-')
                                    ->columnSpanFull(),
                            ]),

                        Section::make(fn () => __('admin.sec_profile_status'))
                            ->description(fn () => __('admin.sec_profile_status_desc'))
                            ->icon('heroicon-o-shield-check')
                            ->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextEntry::make('status')
                                    ->label(fn () => __('admin.profile_status'))
                                    ->badge()
                                    ->color(fn (?string $state): string => match ($state) {
                                        'approved' => 'success',
                                        'pending'  => 'warning',
                                        'rejected' => 'danger',
                                        default    => 'gray',
                                    })
                                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                                        'approved' => __('admin.status_approved'),
                                        'pending'  => __('admin.status_pending'),
                                        'rejected' => __('admin.status_rejected'),
                                        default    => $state ?? '-',
                                    })
                                    ->suffixAction(
                                        Action::make('changeCandidateStatus')
                                            ->label(fn () => __('admin.update_status_action'))
                                            ->icon('heroicon-m-pencil')
                                            ->color('gray')
                                            ->link()
                                            ->visible(fn (?UserProfile $record): bool => ($record?->status ?? 'pending') === 'pending')
                                            ->disabled(fn (?UserProfile $record): bool => ! ($record?->hasUploadedFiles() ?? false))
                                            ->tooltip(fn (?UserProfile $record): ?string => ($record?->hasUploadedFiles() ?? false)
                                                ? null
                                                : __('admin.cannot_decide_without_files'))
                                            ->schema([
                                                Select::make('status')
                                                    ->label(fn () => __('admin.new_candidate_status'))
                                                    ->options([
                                                        'approved' => __('admin.status_approved'),
                                                        'pending'  => __('admin.status_pending'),
                                                        'rejected' => __('admin.status_rejected'),
                                                    ])
                                                    ->default(fn (UserProfile $record) => $record->status ?? 'pending')
                                                    ->required()
                                                    ->live(),
                                                TextInput::make('rejection_reason')
                                                    ->label(fn () => __('admin.rejection_reason'))
                                                    ->default(fn (UserProfile $record) => $record->rejection_reason)
                                                    ->visible(fn (Get $get): bool => $get('status') === 'rejected')
                                                    ->required(fn (Get $get): bool => $get('status') === 'rejected'),
                                            ])
                                            ->action(function (UserProfile $record, array $data): void {
                                                if (in_array($data['status'], ['approved', 'rejected'], true) && ! $record->hasUploadedFiles()) {
                                                    Notification::make()
                                                        ->title($data['status'] === 'approved'
                                                            ? __('admin.cannot_approve_without_files')
                                                            : __('admin.cannot_reject_without_files'))
                                                        ->danger()
                                                        ->send();

                                                    return;
                                                }

                                                $record->update([
                                                    'status'           => $data['status'],
                                                    'rejection_reason' => $data['status'] === 'rejected'
                                                        ? ($data['rejection_reason'] ?? __('admin.status_rejected'))
                                                        : null,
                                                ]);

                                                Notification::make()
                                                    ->title(__('admin.candidate_status_updated_msg'))
                                                    ->success()
                                                    ->send();
                                            })
                                    ),
                                TextEntry::make('rejection_reason')
                                    ->label(fn () => __('admin.rejection_reason'))
                                    ->color('danger')
                                    ->placeholder(fn () => __('admin.no_rejection_reason'))
                                    ->visible(fn (?UserProfile $record): bool => $record?->status === 'rejected' || filled($record?->rejection_reason)),
                                TextEntry::make('candidate_applications_count')
                                    ->label(fn () => __('admin.candidate_submitted_requests'))
                                    ->state(fn ($record) => $record->applications()->where('initiated_by', 'candidate')->count())
                                    ->badge()
                                    ->color('info'),
                                TextEntry::make('company_requests_count')
                                    ->label(fn () => __('admin.company_contact_requests'))
                                    ->state(fn ($record) => $record->applications()->where('initiated_by', 'company')->count())
                                    ->badge()
                                    ->color('primary'),
                                TextEntry::make('created_at')
                                    ->label(fn () => __('admin.created_at'))
                                    ->since()
                                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i:s')),
                                TextEntry::make('updated_at')
                                    ->label(fn () => __('admin.updated_at'))
                                    ->since()
                                    ->tooltip(fn ($record) => $record->updated_at?->format('Y-m-d H:i:s')),
                            ]),
                    ]),

                Grid::make(['default' => 1, 'lg' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Section::make(fn () => __('admin.sec_intro_video'))
                            ->description(fn () => __('admin.sec_intro_video_desc'))
                            ->icon('heroicon-o-video-camera')
                            ->columnSpan(['default' => 1, 'lg' => 1])
                            ->schema([
                                TextEntry::make('video.status')
                                    ->label(fn () => __('admin.video_status'))
                                    ->badge()
                                    ->visible(fn (?UserProfile $record): bool => filled($record?->video))
                                    ->color(fn (?string $state): string => match ($state) {
                                        'approved' => 'success',
                                        'pending'  => 'warning',
                                        'rejected' => 'danger',
                                        default    => 'gray',
                                    })
                                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                                        'approved' => __('admin.status_approved'),
                                        'pending'  => __('admin.status_pending'),
                                        'rejected' => __('admin.status_rejected'),
                                        default    => $state ?? '-',
                                    })
                                    ->suffixAction(
                                        Action::make('changeVideoStatus')
                                            ->label(fn () => __('admin.update_status_action'))
                                            ->icon('heroicon-m-pencil')
                                            ->color('gray')
                                            ->link()
                                            ->visible(fn (?UserProfile $record): bool => filled($record?->video))
                                            ->schema([
                                                Select::make('status')
                                                    ->label(fn () => __('admin.new_video_status'))
                                                    ->options([
                                                        'approved' => __('admin.status_approved'),
                                                        'pending'  => __('admin.status_pending'),
                                                        'rejected' => __('admin.status_rejected'),
                                                    ])
                                                    ->default(fn (UserProfile $record) => $record->video?->status ?? 'pending')
                                                    ->required()
                                                    ->live(),
                                                TextInput::make('rejection_reason')
                                                    ->label(fn () => __('admin.rejection_reason'))
                                                    ->default(fn (UserProfile $record) => $record->video?->rejection_reason)
                                                    ->visible(fn (Get $get): bool => $get('status') === 'rejected')
                                                    ->required(fn (Get $get): bool => $get('status') === 'rejected'),
                                            ])
                                            ->action(function (UserProfile $record, array $data): void {
                                                $video = $record->video;
                                                if (!$video) {
                                                    return;
                                                }

                                                $video->update([
                                                    'status'           => $data['status'],
                                                    'rejection_reason' => $data['status'] === 'rejected'
                                                        ? ($data['rejection_reason'] ?? __('admin.status_rejected'))
                                                        : null,
                                                ]);

                                                Notification::make()
                                                    ->title(__('admin.video_updated_msg'))
                                                    ->success()
                                                    ->send();
                                            })
                                    ),
                                TextEntry::make('video.duration_seconds')
                                    ->label(fn () => __('admin.video_duration'))
                                    ->suffix(fn () => __('admin.seconds_suffix'))
                                    ->visible(fn (?UserProfile $record): bool => filled($record?->video?->duration_seconds)),
                                TextEntry::make('video.rejection_reason')
                                    ->label(fn () => __('admin.rejection_reason'))
                                    ->color('danger')
                                    ->visible(fn (?UserProfile $record): bool => $record?->video?->status === 'rejected' && filled($record?->video?->rejection_reason)),
                                ViewEntry::make('video_player')
                                    ->hiddenLabel()
                                    ->view('filament.resources.documents.video-player'),
                            ]),

                        Section::make(fn () => __('admin.sec_documents_list'))
                            ->description(fn () => __('admin.sec_documents_list_desc'))
                            ->icon('heroicon-o-document-text')
                            ->columnSpan(['default' => 1, 'lg' => 2])
                            ->headerActions([
                                Action::make('downloadAllImagesPdf')
                                    ->label(fn () => __('admin.download_all_images_pdf'))
                                    ->icon('heroicon-m-document-arrow-down')
                                    ->color('primary')
                                    ->outlined()
                                    ->visible(fn (?UserProfile $record): bool => $record?->hasImageDocuments() ?? false)
                                    ->url(fn (UserProfile $record): string => route('admin.user-profiles.images-pdf', $record))
                                    ->extraAttributes(fn (UserProfile $record): array => [
                                        'download' => "candidate_{$record->id}_documents.pdf",
                                    ]),
                            ])
                            ->schema([
                                TextEntry::make('no_documents_notice')
                                    ->hiddenLabel()
                                    ->default(fn () => __('admin.no_documents'))
                                    ->color('gray')
                                    ->visible(fn (?UserProfile $record): bool => $record?->documents?->isEmpty() ?? true),

                                RepeatableEntry::make('documents')
                                    ->label(fn () => __('admin.uploaded_documents'))
                                    ->hiddenLabel()
                                    ->visible(fn (?UserProfile $record): bool => $record?->documents?->isNotEmpty() ?? false)
                                    ->grid(['default' => 1, 'md' => 2])
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('document_type_name')
                                            ->label(fn () => __('admin.document_type'))
                                            ->badge()
                                            ->color('primary'),
                                        TextEntry::make('is_approved')
                                            ->label(fn () => __('admin.status'))
                                            ->badge()
                                            ->color(fn ($state): string => $state ? 'success' : 'danger')
                                            ->formatStateUsing(fn ($state): string => $state ? __('admin.status_approved') : __('admin.status_rejected'))
                                            ->suffixAction(
                                                Action::make('changeDocumentStatus')
                                                    ->label(fn () => __('admin.update_status_action'))
                                                    ->icon('heroicon-m-pencil')
                                                    ->color('gray')
                                                    ->link()
                                                    ->schema([
                                                        Toggle::make('is_approved')
                                                            ->label(fn () => __('admin.approved_toggle'))
                                                            ->default(fn (Document $record) => (bool) $record->is_approved)
                                                            ->live(),
                                                        TextInput::make('rejection_reason')
                                                            ->label(fn () => __('admin.rejection_reason'))
                                                            ->default(fn (Document $record) => $record->rejection_reason)
                                                            ->visible(fn (Get $get): bool => !$get('is_approved'))
                                                            ->required(fn (Get $get): bool => !$get('is_approved')),
                                                    ])
                                                    ->action(function (Document $record, array $data): void {
                                                        $approved = (bool) ($data['is_approved'] ?? false);
                                                        $record->update([
                                                            'is_approved'      => $approved,
                                                            'rejection_reason' => $approved ? null : ($data['rejection_reason'] ?? __('admin.status_rejected')),
                                                        ]);

                                                        Notification::make()
                                                            ->title(__('admin.document_status_updated_msg'))
                                                            ->success()
                                                            ->send();
                                                    })
                                            ),
                                        TextEntry::make('rejection_reason')
                                            ->label(fn () => __('admin.rejection_reason'))
                                            ->color('danger')
                                            ->visible(fn ($record): bool => $record instanceof Document && !$record->is_approved && filled($record->rejection_reason))
                                            ->columnSpanFull(),
                                        ViewEntry::make('file_preview')
                                            ->hiddenLabel()
                                            ->view('filament.resources.documents.document-file-preview')
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
