<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Models\Document;
use App\Models\UserProfile;
use App\Models\Video;
use App\Services\NotificationService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;

class ViewDocument extends ViewRecord
{
    protected static string $resource = DocumentResource::class;

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        $user = $this->getRecord();

        return $user->name ?? $user->phone ?? $user->email ?? __('admin.documents');
    }

    public function getHeader(): ?\Illuminate\Contracts\View\View
    {
        return view('filament.resources.documents.header', [
            'title'       => $this->getTitle(),
            'breadcrumbs' => $this->getBreadcrumbs(),
            'actions'     => $this->getCachedHeaderActions(),
            'record'      => $this->getRecord(),
        ]);
    }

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
                ->action(function () {
                    $user = $this->getRecord();

                    Document::withoutEvents(function () use ($user) {
                        foreach ($user->documents as $doc) {
                            $doc->update([
                                'is_approved'      => true,
                                'rejection_reason' => null,
                            ]);
                        }
                    });

                    if ($user->video) {
                        Video::withoutEvents(function () use ($user) {
                            $user->video->update([
                                'status'           => 'approved',
                                'rejection_reason' => null,
                            ]);
                        });
                    }

                    if ($user->candidateProfile) {
                        UserProfile::withoutEvents(function () use ($user) {
                            $user->candidateProfile->update([
                                'status'           => 'approved',
                                'rejection_reason' => null,
                            ]);
                        });
                    }

                    /** @var NotificationService $notificationService */
                    $notificationService = app(NotificationService::class);
                    $notificationService->sendAppNotification(
                        $user->id,
                        'تم اعتماد كافة المستندات والملف الشخصي',
                        'All Documents & Profile Approved',
                        'تهانينا! تم مراجعة واعتماد كافة مستنداتك وملفك الشخصي بنجاح، وحسابك الآن مفعل بالكامل.',
                        'Congratulations! All your documents and profile have been successfully reviewed and approved.',
                        'documents_bulk_approval',
                        ['user_id' => $user->id, 'status' => 'approved']
                    );

                    Notification::make()
                        ->title(__('admin.approve_all_success'))
                        ->success()
                        ->send();

                    return redirect(DocumentResource::getUrl('view', ['record' => $user->id]));
                }),

            Action::make('reject_all')
                ->label(fn () => __('admin.reject_all'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->modalHeading(fn () => __('admin.reject_all_heading'))
                ->modalDescription(fn () => __('admin.reject_all_desc'))
                ->form(function (): array {
                    $user = $this->getRecord();
                    $fields = [];

                    $docTypes = [
                        'cv'             => __('admin.doc_cv'),
                        'national_id'    => __('admin.doc_national_id'),
                        'passport'       => __('admin.doc_passport'),
                        'personal_photo' => __('admin.doc_personal_photo'),
                    ];

                    if ($user->candidateProfile && empty($user->candidateProfile->rejection_reason)) {
                        $fields[] = Textarea::make('candidate_profile_reason')
                            ->label(__('admin.profile_rejection_section'))
                            ->rows(2)
                            ->required();
                    }

                    if ($user->video && empty($user->video->rejection_reason)) {
                        $fields[] = Textarea::make('video_reason')
                            ->label(__('admin.sec_intro_video') . ' - ' . __('admin.rejection_reason'))
                            ->rows(2)
                            ->required();
                    }

                    foreach ($user->documents as $doc) {
                        if (empty($doc->rejection_reason)) {
                            $typeLabel = $docTypes[$doc->document_type] ?? $doc->document_type;
                            $fields[] = Textarea::make("doc_reason_{$doc->id}")
                                ->label(__('admin.rejection_reason') . ": {$typeLabel}")
                                ->rows(2)
                                ->required();
                        }
                    }

                    if (empty($fields)) {
                        $fields[] = Textarea::make('already_have_reasons_notice')
                            ->label(__('admin.note'))
                            ->default(__('admin.already_have_reasons_notice'))
                            ->disabled()
                            ->rows(2);
                    }

                    return $fields;
                })
                ->action(function (array $data) {
                    $user = $this->getRecord();
                    $docTypes = [
                        'cv'             => 'السيرة الذاتية (CV)',
                        'national_id'    => 'الهوية الوطنية',
                        'passport'       => 'جواز السفر',
                        'personal_photo' => 'صورة شخصية',
                    ];

                    $rejectionsAr = [];
                    $rejectionsEn = [];

                    Document::withoutEvents(function () use ($user, $data, $docTypes, &$rejectionsAr, &$rejectionsEn) {
                        foreach ($user->documents as $doc) {
                            $reasonKey = "doc_reason_{$doc->id}";
                            $reason = !empty($data[$reasonKey])
                                ? trim($data[$reasonKey])
                                : (!empty($doc->rejection_reason) ? $doc->rejection_reason : 'تم رفض المستند');

                            $typeLabel = $docTypes[$doc->document_type] ?? $doc->document_type;

                            $doc->update([
                                'is_approved'      => false,
                                'rejection_reason' => $reason,
                            ]);
                            $rejectionsAr[] = "📌 مستند ({$typeLabel}):\n-السبب: {$reason}";
                            $rejectionsEn[] = "📌 Document ({$typeLabel}):\n-Reason: {$reason}";
                        }
                    });

                    if ($user->video) {
                        Video::withoutEvents(function () use ($user, $data, &$rejectionsAr, &$rejectionsEn) {
                            $videoReason = !empty($data['video_reason'])
                                ? trim($data['video_reason'])
                                : (!empty($user->video->rejection_reason) ? $user->video->rejection_reason : 'تم رفض الفيديو');

                            $user->video->update([
                                'status'           => 'rejected',
                                'rejection_reason' => $videoReason,
                            ]);
                            $rejectionsAr[] = "📌 الفيديو التعريفي:\n-السبب: {$videoReason}";
                            $rejectionsEn[] = "📌 Intro Video:\n-Reason: {$videoReason}";
                        });
                    }

                    if ($user->candidateProfile) {
                        UserProfile::withoutEvents(function () use ($user, $data, &$rejectionsAr, &$rejectionsEn) {
                            $profileReason = !empty($data['candidate_profile_reason'])
                                ? trim($data['candidate_profile_reason'])
                                : (!empty($user->candidateProfile->rejection_reason) ? $user->candidateProfile->rejection_reason : 'تم رفض الملف الشخصي');

                            $user->candidateProfile->update([
                                'status'           => 'rejected',
                                'rejection_reason' => $profileReason,
                            ]);
                            $rejectionsAr[] = "📌 الملف الشخصي:\n-السبب: {$profileReason}";
                            $rejectionsEn[] = "📌 Candidate Profile:\n-Reason: {$profileReason}";
                        });
                    }

                    /** @var NotificationService $notificationService */
                    $notificationService = app(NotificationService::class);

                    $fullMsgAr = "تم مراجعة مستنداتك وحسابك وتحديث حالتها كالتالي:\n\n" . implode("\n\n", $rejectionsAr);
                    $fullMsgEn = "Your documents and profile have been reviewed with the following updates:\n\n" . implode("\n\n", $rejectionsEn);

                    $notificationService->sendAppNotification(
                        $user->id,
                        'تحديث حالة المستندات والملف الشخصي',
                        'Documents & Profile Status Update',
                        $fullMsgAr,
                        $fullMsgEn,
                        'documents_bulk_rejection',
                        ['user_id' => $user->id, 'status' => 'rejected']
                    );

                    Notification::make()
                        ->title(__('admin.reject_all_success'))
                        ->danger()
                        ->send();

                    return redirect(DocumentResource::getUrl('view', ['record' => $user->id]));
                }),

            Action::make('reject_partial')
                ->label(fn () => __('admin.reject_partial'))
                ->icon('heroicon-o-exclamation-triangle')
                ->color('warning')
                ->modalHeading(fn () => __('admin.reject_partial_heading'))
                ->modalDescription(fn () => __('admin.reject_partial_desc'))
                ->form(function (): array {
                    $user = $this->getRecord();
                    $fields = [];

                    $docTypes = [
                        'cv'             => __('admin.doc_cv'),
                        'national_id'    => __('admin.doc_national_id'),
                        'passport'       => __('admin.doc_passport'),
                        'personal_photo' => __('admin.doc_personal_photo'),
                    ];

                    foreach ($user->documents as $doc) {
                        $typeLabel = $docTypes[$doc->document_type] ?? $doc->document_type;
                        $statusBadge = $doc->is_approved ? __('admin.status_approved') : __('admin.status_pending');

                        $fields[] = Section::make("{$typeLabel} — {$statusBadge}")
                            ->schema([
                                Toggle::make("reject_doc_{$doc->id}")
                                    ->label(__('admin.reject_this_document'))
                                    ->default(false)
                                    ->live(),
                                Textarea::make("doc_reason_{$doc->id}")
                                    ->label(__('admin.rejection_reason'))
                                    ->rows(2)
                                    ->required(fn ($get) => $get("reject_doc_{$doc->id}"))
                                    ->visible(fn ($get) => $get("reject_doc_{$doc->id}")),
                            ])
                            ->compact();
                    }

                    if ($user->video) {
                        $videoStatus = $user->video->status === 'approved' ? __('admin.status_approved') : __('admin.status_pending');
                        $fields[] = Section::make(__('admin.sec_intro_video') . " — {$videoStatus}")
                            ->schema([
                                Toggle::make('reject_video')
                                    ->label(__('admin.reject_video_toggle'))
                                    ->default(false)
                                    ->live(),
                                Textarea::make('video_reason')
                                    ->label(__('admin.rejection_reason'))
                                    ->rows(2)
                                    ->required(fn ($get) => $get('reject_video'))
                                    ->visible(fn ($get) => $get('reject_video')),
                            ])
                            ->compact();
                    }

                    $fields[] = Section::make(__('admin.profile_rejection_section'))
                        ->description(__('admin.profile_rejection_desc'))
                        ->schema([
                            Textarea::make('candidate_profile_reason')
                                ->label(__('admin.rejection_reason'))
                                ->rows(2)
                                ->required(),
                        ])
                        ->compact();

                    return $fields;
                })
                ->action(function (array $data) {
                    $user = $this->getRecord();
                    $docTypes = [
                        'cv'             => 'السيرة الذاتية (CV)',
                        'national_id'    => 'الهوية الوطنية',
                        'passport'       => 'جواز السفر',
                        'personal_photo' => 'صورة شخصية',
                    ];

                    $rejectionsAr = [];
                    $rejectionsEn = [];

                    Document::withoutEvents(function () use ($user, $data, $docTypes, &$rejectionsAr, &$rejectionsEn) {
                        foreach ($user->documents as $doc) {
                            if (!empty($data["reject_doc_{$doc->id}"])) {
                                $reason = trim($data["doc_reason_{$doc->id}"] ?? 'تم رفض المستند');
                                $typeLabel = $docTypes[$doc->document_type] ?? $doc->document_type;

                                $doc->update([
                                    'is_approved'      => false,
                                    'rejection_reason' => $reason,
                                ]);

                                $rejectionsAr[] = "📌 مستند ({$typeLabel}):\n-السبب: {$reason}";
                                $rejectionsEn[] = "📌 Document ({$typeLabel}):\n-Reason: {$reason}";
                            }
                        }
                    });

                    if ($user->video && !empty($data['reject_video'])) {
                        Video::withoutEvents(function () use ($user, $data, &$rejectionsAr, &$rejectionsEn) {
                            $videoReason = trim($data['video_reason'] ?? 'تم رفض الفيديو');
                            $user->video->update([
                                'status'           => 'rejected',
                                'rejection_reason' => $videoReason,
                            ]);
                            $rejectionsAr[] = "📌 الفيديو التعريفي:\n-السبب: {$videoReason}";
                            $rejectionsEn[] = "📌 Intro Video:\n-Reason: {$videoReason}";
                        });
                    }

                    if ($user->candidateProfile) {
                        $profileReason = trim($data['candidate_profile_reason'] ?? 'بعض مستنداتك تحتاج مراجعة');
                        UserProfile::withoutEvents(function () use ($user, $profileReason) {
                            $user->candidateProfile->update([
                                'status'           => 'rejected',
                                'rejection_reason' => $profileReason,
                            ]);
                        });
                        $rejectionsAr[] = "📌 الملف الشخصي:\n-السبب: {$profileReason}";
                        $rejectionsEn[] = "📌 Candidate Profile:\n-Reason: {$profileReason}";
                    }

                    /** @var NotificationService $notificationService */
                    $notificationService = app(NotificationService::class);

                    $fullMsgAr = "تم مراجعة مستنداتك وتحديث بعضها كالتالي:\n\n" . implode("\n\n", $rejectionsAr);
                    $fullMsgEn = "Some of your documents have been reviewed with the following updates:\n\n" . implode("\n\n", $rejectionsEn);

                    $notificationService->sendAppNotification(
                        $user->id,
                        'تحديث حالة بعض المستندات',
                        'Partial Documents Status Update',
                        $fullMsgAr,
                        $fullMsgEn,
                        'documents_partial_rejection',
                        ['user_id' => $user->id, 'status' => 'rejected']
                    );

                    Notification::make()
                        ->title(__('admin.reject_partial_success'))
                        ->warning()
                        ->send();

                    return redirect(DocumentResource::getUrl('view', ['record' => $user->id]));
                }),

            Action::make('delete_documents')
                ->label(fn () => __('admin.delete_all_documents'))
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading(fn () => __('admin.delete_docs_heading'))
                ->modalDescription(fn () => __('admin.delete_docs_desc'))
                ->action(function () {
                    $user = $this->getRecord();
                    DocumentResource::deleteUserDocuments($user);

                    Notification::make()
                        ->title(__('admin.delete_docs_success'))
                        ->body(__('admin.delete_docs_success_body'))
                        ->success()
                        ->send();

                    return redirect(DocumentResource::getUrl('index'));
                }),

            EditAction::make()
                ->label(fn () => __('admin.edit_details')),
        ];
    }
}
