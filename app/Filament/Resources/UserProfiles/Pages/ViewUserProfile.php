<?php

namespace App\Filament\Resources\UserProfiles\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Filament\Resources\UserProfiles\UserProfileResource;
use App\Models\Document;
use App\Models\UserProfile;
use App\Models\Video;
use App\Services\NotificationService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

class ViewUserProfile extends ViewRecord
{
    protected static string $resource = UserProfileResource::class;

    public function getSubheading(): ?string
    {
        return __('admin.sub_candidates_list');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('status_approved_badge')
                ->label(fn () => __('admin.status_accepted_badge'))
                ->icon('heroicon-m-check-circle')
                ->color('success')
                ->outlined()
                ->disabled()
                ->extraAttributes(['class' => 'mk-decision-pill mk-decision-approved'])
                ->visible(fn () => $this->getRecord()?->status === 'approved'),

            Action::make('status_rejected_badge')
                ->label(fn () => __('admin.status_rejected_badge'))
                ->icon('heroicon-m-x-circle')
                ->color('danger')
                ->outlined()
                ->disabled()
                ->extraAttributes(['class' => 'mk-decision-pill mk-decision-rejected'])
                ->visible(fn () => $this->getRecord()?->status === 'rejected'),

            Action::make('approve_all')
                ->label(fn () => __('admin.approve_profile_action'))
                ->icon('heroicon-m-check')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading(fn () => __('admin.approve_all_heading'))
                ->modalDescription(fn () => __('admin.approve_all_desc'))
                ->disabled(fn (): bool => ! ($this->getRecord()?->hasUploadedFiles() ?? false))
                ->tooltip(fn (): ?string => ($this->getRecord()?->hasUploadedFiles() ?? false)
                    ? null
                    : __('admin.cannot_approve_without_files'))
                ->visible(fn () => filled($this->getRecord()?->user_id) && !in_array($this->getRecord()?->status, ['approved', 'rejected'], true))
                ->action(function (): void {
                    /** @var UserProfile $profile */
                    $profile = $this->getRecord();
                    $user = $profile->user;

                    if (!$user || ! $this->ensureHasUploadedFiles($profile, 'admin.cannot_approve_without_files')) {
                        return;
                    }

                    Document::withoutEvents(function () use ($user) {
                        Document::where('user_id', $user->id)->update([
                            'is_approved'      => true,
                            'rejection_reason' => null,
                        ]);
                    });

                    Video::withoutEvents(function () use ($user) {
                        Video::where('user_id', $user->id)->update([
                            'status'           => 'approved',
                            'rejection_reason' => null,
                        ]);
                    });

                    UserProfile::withoutEvents(function () use ($profile) {
                        $profile->update([
                            'status'           => 'approved',
                            'rejection_reason' => null,
                        ]);
                    });

                    app(NotificationService::class)->sendAppNotification(
                        $user->id,
                        'تم اعتماد ملفك وجميع مستنداتك 🎉',
                        'Your Profile & All Documents Have Been Approved 🎉',
                        'تهانينا! تمت مراجعة ملفك الشخصي وجميع الوثائق والفيديو التعريفي بنجاح وتم اعتماد حسابك للظهور للشركات.',
                        'Congratulations! Your profile, uploaded documents, and intro video have been reviewed and approved for employers.',
                        'profile_approved',
                        ['status' => 'approved']
                    );

                    Notification::make()
                        ->title(__('admin.approve_all_success'))
                        ->success()
                        ->send();

                    $this->redirect(UserProfileResource::getUrl('view', ['record' => $profile->id]));
                }),

            Action::make('reject_partial')
                ->label(fn () => __('admin.review_reject_action'))
                ->color('gray')
                ->outlined()
                ->disabled(fn (): bool => ! ($this->getRecord()?->hasUploadedFiles() ?? false))
                ->tooltip(fn (): ?string => ($this->getRecord()?->hasUploadedFiles() ?? false)
                    ? null
                    : __('admin.cannot_reject_without_files'))
                ->modalHeading(fn () => __('admin.reject_partial_heading'))
                ->modalDescription(fn () => __('admin.reject_partial_desc'))
                ->visible(fn () => filled($this->getRecord()?->user_id) && !in_array($this->getRecord()?->status, ['approved', 'rejected'], true))
                ->schema(function (): array {
                    /** @var UserProfile $profile */
                    $profile = $this->getRecord();
                    $profile->loadMissing(['documents', 'video']);

                    $fields = [
                        Textarea::make('profile_reason')
                            ->label(fn () => __('admin.reject_general_reason'))
                            ->default($profile->rejection_reason)
                            ->rows(2)
                            ->required(),
                    ];

                    $itemFields = [];
                    foreach ($profile->documents as $doc) {
                        $itemFields[] = Checkbox::make("reject_doc_{$doc->id}")
                            ->label($doc->document_type_name . ' — ' . __('admin.reject_this_document'))
                            ->live();
                        $itemFields[] = Textarea::make("reason_doc_{$doc->id}")
                            ->label(__('admin.rejection_reason'))
                            ->default($doc->rejection_reason)
                            ->rows(2)
                            ->required()
                            ->visible(fn (Get $get): bool => (bool) $get("reject_doc_{$doc->id}"));
                    }

                    if ($profile->video) {
                        $itemFields[] = Checkbox::make('reject_video')
                            ->label(fn () => __('admin.reject_video_toggle'))
                            ->live();
                        $itemFields[] = Textarea::make('reason_video')
                            ->label(__('admin.rejection_reason'))
                            ->default($profile->video->rejection_reason)
                            ->rows(2)
                            ->required()
                            ->visible(fn (Get $get): bool => (bool) $get('reject_video'));
                    }

                    if (!empty($itemFields)) {
                        $fields[] = Section::make(fn () => __('admin.sec_documents_list'))
                            ->description(fn () => __('admin.reject_partial_desc'))
                            ->collapsible()
                            ->schema($itemFields);
                    }

                    return $fields;
                })
                ->action(function (array $data): void {
                    /** @var UserProfile $profile */
                    $profile = $this->getRecord();
                    $user = $profile->user;

                    if (!$user || ! $this->ensureHasUploadedFiles($profile, 'admin.cannot_reject_without_files')) {
                        return;
                    }

                    $profile->loadMissing(['documents', 'video']);
                    $reasonsAr = [];
                    $reasonsEn = [];

                    Document::withoutEvents(function () use ($profile, $data, &$reasonsAr, &$reasonsEn) {
                        foreach ($profile->documents as $doc) {
                            if (!empty($data["reject_doc_{$doc->id}"])) {
                                $reason = $data["reason_doc_{$doc->id}"] ?? '';
                                $doc->update([
                                    'is_approved'      => false,
                                    'rejection_reason' => $reason,
                                ]);
                                $labelAr = match ($doc->document_type) {
                                    'cv'             => __('admin.doc_cv', [], 'ar'),
                                    'national_id'    => __('admin.doc_national_id', [], 'ar'),
                                    'passport'       => __('admin.doc_passport', [], 'ar'),
                                    'personal_photo' => __('admin.doc_personal_photo', [], 'ar'),
                                    default          => $doc->document_type,
                                };
                                $labelEn = match ($doc->document_type) {
                                    'cv'             => __('admin.doc_cv', [], 'en'),
                                    'national_id'    => __('admin.doc_national_id', [], 'en'),
                                    'passport'       => __('admin.doc_passport', [], 'en'),
                                    'personal_photo' => __('admin.doc_personal_photo', [], 'en'),
                                    default          => $doc->document_type,
                                };
                                $reasonsAr[] = "• {$labelAr}: {$reason}";
                                $reasonsEn[] = "• {$labelEn}: {$reason}";
                            }
                        }
                    });

                    if ($profile->video && !empty($data['reject_video'])) {
                        $videoReason = $data['reason_video'] ?? '';
                        Video::withoutEvents(fn () => $profile->video->update([
                            'status'           => 'rejected',
                            'rejection_reason' => $videoReason,
                        ]));
                        $reasonsAr[] = "• الفيديو التعريفي: {$videoReason}";
                        $reasonsEn[] = "• Intro Video: {$videoReason}";
                    }

                    $profileReason = $data['profile_reason'];
                    UserProfile::withoutEvents(fn () => $profile->update([
                        'status'           => 'rejected',
                        'rejection_reason' => $profileReason,
                    ]));
                    $reasonsAr[] = "• سبب الرفض: {$profileReason}";
                    $reasonsEn[] = "• Reason: {$profileReason}";

                    app(NotificationService::class)->sendAppNotification(
                        $user->id,
                        'ملاحظات حول ملفك الشخصي ⚠️',
                        'Review Notes on Your Profile ⚠️',
                        "يرجى مراجعة الملاحظات التالية وإعادة التقديم:\n" . implode("\n", $reasonsAr),
                        "Please review the following notes and re-submit:\n" . implode("\n", $reasonsEn),
                        'documents_rejected',
                        ['status' => 'rejected']
                    );

                    Notification::make()
                        ->title(__('admin.reject_partial_success'))
                        ->info()
                        ->send();

                    $this->redirect(UserProfileResource::getUrl('view', ['record' => $profile->id]));
                }),

            EditAction::make()
                ->color('gray')
                ->outlined(),

            ActionGroup::make([
                Action::make('reopen_review')
                    ->label(fn () => __('admin.reopen_review_action'))
                    ->icon('heroicon-m-arrow-uturn-left')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn () => in_array($this->getRecord()?->status, ['approved', 'rejected'], true))
                    ->action(function (): void {
                        /** @var UserProfile $profile */
                        $profile = $this->getRecord();
                        UserProfile::withoutEvents(fn () => $profile->update([
                            'status'           => 'pending',
                            'rejection_reason' => null,
                        ]));

                        Notification::make()
                            ->title(__('admin.reopen_review_success'))
                            ->success()
                            ->send();

                        $this->redirect(UserProfileResource::getUrl('view', ['record' => $profile->id]));
                    }),
                Action::make('delete_documents')
                    ->label(fn () => __('admin.delete_all_documents'))
                    ->icon('heroicon-m-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(fn () => __('admin.delete_docs_heading'))
                    ->modalDescription(fn () => __('admin.delete_docs_desc'))
                    ->visible(fn () => ($this->getRecord()?->documents()->exists() ?? false) || ($this->getRecord()?->video()->exists() ?? false))
                    ->action(function (): void {
                        /** @var UserProfile $profile */
                        $profile = $this->getRecord();
                        if ($profile->user) {
                            DocumentResource::deleteUserDocuments($profile->user);
                        } elseif ($profile->status !== 'pending' || filled($profile->rejection_reason)) {
                            UserProfile::withoutEvents(fn () => $profile->update([
                                'status'           => 'pending',
                                'rejection_reason' => null,
                            ]));
                        }

                        Notification::make()
                            ->title(__('admin.delete_docs_success'))
                            ->body(__('admin.delete_docs_success_body'))
                            ->success()
                            ->send();

                        $this->redirect(UserProfileResource::getUrl('view', ['record' => $profile->id]));
                    }),
                DeleteAction::make()
                    ->label(fn () => __('admin.delete_candidate_action'))
                    ->modalHeading(fn () => __('admin.delete_candidate_heading'))
                    ->modalDescription(fn () => __('admin.delete_candidate_desc'))
                    ->successNotificationTitle(fn () => __('admin.candidate_deleted_success'))
                    ->successRedirectUrl(fn () => UserProfileResource::getUrl('index'))
                    ->using(function (UserProfile $record): bool {
                        UserProfileResource::deleteCandidateCompletely($record);

                        return true;
                    }),
            ])
                ->label(fn () => __('admin.more_actions'))
                ->icon('heroicon-m-ellipsis-horizontal')
                ->color('gray')
                ->outlined(),
        ];
    }

    /**
     * Ensure the candidate has uploaded at least one document or video before applying a review decision.
     */
    protected function ensureHasUploadedFiles(UserProfile $profile, string $errorKey): bool
    {
        if ($profile->hasUploadedFiles()) {
            return true;
        }

        Notification::make()
            ->title(__($errorKey))
            ->danger()
            ->send();

        return false;
    }
}
