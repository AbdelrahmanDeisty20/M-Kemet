<?php

namespace App\Filament\Resources\UserProfiles\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Filament\Resources\UserProfiles\UserProfileResource;
use App\Models\Document;
use App\Models\UserProfile;
use App\Models\Video;
use App\Services\NotificationService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

class ViewUserProfile extends ViewRecord
{
    protected static string $resource = UserProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve_all')
                ->label(fn () => __('admin.approve_all'))
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading(fn () => __('admin.approve_all_heading'))
                ->modalDescription(fn () => __('admin.approve_all_desc'))
                ->visible(fn () => filled($this->getRecord()?->user_id))
                ->action(function (): void {
                    /** @var UserProfile $profile */
                    $profile = $this->getRecord();
                    $user = $profile->user;

                    if (!$user) {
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

            Action::make('reject_all')
                ->label(fn () => __('admin.reject_all'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->modalHeading(fn () => __('admin.reject_all_heading'))
                ->modalDescription(fn () => __('admin.reject_all_desc'))
                ->visible(fn () => filled($this->getRecord()?->user_id))
                ->schema(function (): array {
                    /** @var UserProfile $profile */
                    $profile = $this->getRecord();
                    $profile->loadMissing(['documents', 'video']);

                    $fields = [];

                    foreach ($profile->documents as $doc) {
                        if (blank($doc->rejection_reason)) {
                            $fields[] = Textarea::make("doc_{$doc->id}")
                                ->label($doc->document_type_name . ' — ' . __('admin.rejection_reason'))
                                ->rows(2)
                                ->required();
                        }
                    }

                    if ($profile->video && blank($profile->video->rejection_reason)) {
                        $fields[] = Textarea::make('video_reason')
                            ->label(__('admin.video') . ' — ' . __('admin.rejection_reason'))
                            ->rows(2)
                            ->required();
                    }

                    if (blank($profile->rejection_reason)) {
                        $fields[] = Textarea::make('profile_reason')
                            ->label(__('admin.profile_status') . ' — ' . __('admin.rejection_reason'))
                            ->rows(2)
                            ->required();
                    }

                    if (empty($fields)) {
                        $fields[] = Placeholder::make('already_rejected_notice')
                            ->label(fn () => __('admin.note'))
                            ->content(fn () => __('admin.already_have_reasons_notice'));
                    }

                    return $fields;
                })
                ->action(function (array $data): void {
                    /** @var UserProfile $profile */
                    $profile = $this->getRecord();
                    $user = $profile->user;

                    if (!$user) {
                        return;
                    }

                    $profile->loadMissing(['documents', 'video']);
                    $reasonsAr = [];
                    $reasonsEn = [];

                    Document::withoutEvents(function () use ($profile, $data, &$reasonsAr, &$reasonsEn) {
                        foreach ($profile->documents as $doc) {
                            $reason = $data["doc_{$doc->id}"] ?? $doc->rejection_reason;
                            if (filled($reason)) {
                                $doc->update([
                                    'is_approved'      => false,
                                    'rejection_reason' => $reason,
                                ]);
                                $reasonsAr[] = "• {$doc->document_type_name}: {$reason}";
                                $reasonsEn[] = "• {$doc->document_type_name}: {$reason}";
                            }
                        }
                    });

                    if ($profile->video) {
                        $videoReason = $data['video_reason'] ?? $profile->video->rejection_reason;
                        if (filled($videoReason)) {
                            Video::withoutEvents(fn () => $profile->video->update([
                                'status'           => 'rejected',
                                'rejection_reason' => $videoReason,
                            ]));
                            $reasonsAr[] = "• الفيديو التعريفي: {$videoReason}";
                            $reasonsEn[] = "• Intro Video: {$videoReason}";
                        }
                    }

                    $profileReason = $data['profile_reason'] ?? $profile->rejection_reason;
                    if (filled($profileReason)) {
                        UserProfile::withoutEvents(fn () => $profile->update([
                            'status'           => 'rejected',
                            'rejection_reason' => $profileReason,
                        ]));
                        $reasonsAr[] = "• سبب رفض الملف: {$profileReason}";
                        $reasonsEn[] = "• Profile: {$profileReason}";
                    }

                    app(NotificationService::class)->sendAppNotification(
                        $user->id,
                        'ملاحظات ومراجعة على مستنداتك وملفك ⚠️',
                        'Review Notes on Your Profile & Documents ⚠️',
                        "يرجى مراجعة الملاحظات التالية وإعادة رفع المطلوب:\n" . implode("\n", $reasonsAr),
                        "Please review the following notes and re-submit the required items:\n" . implode("\n", $reasonsEn),
                        'documents_rejected',
                        ['status' => 'rejected']
                    );

                    Notification::make()
                        ->title(__('admin.reject_all_success'))
                        ->warning()
                        ->send();

                    $this->redirect(UserProfileResource::getUrl('view', ['record' => $profile->id]));
                }),

            Action::make('reject_partial')
                ->label(fn () => __('admin.reject_partial'))
                ->icon('heroicon-o-exclamation-triangle')
                ->color('warning')
                ->modalHeading(fn () => __('admin.reject_partial_heading'))
                ->modalDescription(fn () => __('admin.reject_partial_desc'))
                ->visible(fn () => filled($this->getRecord()?->user_id))
                ->schema(function (): array {
                    /** @var UserProfile $profile */
                    $profile = $this->getRecord();
                    $profile->loadMissing(['documents', 'video']);

                    $fields = [];

                    foreach ($profile->documents as $doc) {
                        $fields[] = Checkbox::make("reject_doc_{$doc->id}")
                            ->label($doc->document_type_name . ' — ' . __('admin.reject_this_document'))
                            ->live();
                        $fields[] = Textarea::make("reason_doc_{$doc->id}")
                            ->label(__('admin.rejection_reason'))
                            ->default($doc->rejection_reason)
                            ->rows(2)
                            ->required()
                            ->visible(fn (Get $get): bool => (bool) $get("reject_doc_{$doc->id}"));
                    }

                    if ($profile->video) {
                        $fields[] = Checkbox::make('reject_video')
                            ->label(fn () => __('admin.reject_video_toggle'))
                            ->live();
                        $fields[] = Textarea::make('reason_video')
                            ->label(__('admin.rejection_reason'))
                            ->default($profile->video->rejection_reason)
                            ->rows(2)
                            ->required()
                            ->visible(fn (Get $get): bool => (bool) $get('reject_video'));
                    }

                    $fields[] = Section::make(fn () => __('admin.profile_rejection_section'))
                        ->description(fn () => __('admin.profile_rejection_desc'))
                        ->schema([
                            Textarea::make('profile_reason')
                                ->label(fn () => __('admin.rejection_reason'))
                                ->default($profile->rejection_reason)
                                ->rows(2)
                                ->required(),
                        ]);

                    return $fields;
                })
                ->action(function (array $data): void {
                    /** @var UserProfile $profile */
                    $profile = $this->getRecord();
                    $user = $profile->user;

                    if (!$user) {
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
                                $reasonsAr[] = "• {$doc->document_type_name}: {$reason}";
                                $reasonsEn[] = "• {$doc->document_type_name}: {$reason}";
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
                        'تحديث مراجعة مستنداتك وملفك ⚠️',
                        'Partial Review Notes on Your Documents ⚠️',
                        "يرجى مراجعة البنود التالية وإعادة رفعها:\n" . implode("\n", $reasonsAr),
                        "Please review and re-upload the following items:\n" . implode("\n", $reasonsEn),
                        'documents_rejected',
                        ['status' => 'rejected']
                    );

                    Notification::make()
                        ->title(__('admin.reject_partial_success'))
                        ->warning()
                        ->send();

                    $this->redirect(UserProfileResource::getUrl('view', ['record' => $profile->id]));
                }),

            Action::make('delete_documents')
                ->label(fn () => __('admin.delete_all_documents'))
                ->icon('heroicon-o-trash')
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
                    }

                    Notification::make()
                        ->title(__('admin.delete_docs_success'))
                        ->body(__('admin.delete_docs_success_body'))
                        ->success()
                        ->send();

                    $this->redirect(UserProfileResource::getUrl('view', ['record' => $profile->id]));
                }),

            EditAction::make(),
        ];
    }
}
