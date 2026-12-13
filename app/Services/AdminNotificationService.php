<?php

namespace App\Services;

use App\Filament\Resources\Applications\ApplicationResource;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Documents\DocumentResource;
use App\Filament\Resources\UserProfiles\UserProfileResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Application;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class AdminNotificationService
{
    /**
     * جلب كافة حسابات الأدمن المسؤولة عن استقبال الإشعارات
     */
    protected static function getAdmins()
    {
        return User::where('user_type', 'admin')->get();
    }

    /**
     * إزالة الإشعارات غير المقروءة المكررة قبل إرسال إشعار جديد.
     * عند تحديد matchUrlOnly = true يتم استبدال أي إشعار غير مقروء لنفس العنوان والرابط (مثل تحديث مستندات المرشح).
     */
    protected static function removeUnreadDuplicates($admins, string $title, string $viewUrl, ?string $body = null, bool $matchUrlOnly = false): void
    {
        foreach ($admins as $admin) {
            $admin->unreadNotifications()
                ->get()
                ->filter(function ($notification) use ($title, $viewUrl, $body, $matchUrlOnly): bool {
                    $data = is_array($notification->data)
                        ? $notification->data
                        : json_decode((string) $notification->data, true);

                    if (! is_array($data)) {
                        return false;
                    }

                    $notifTitle = $data['title'] ?? null;
                    $notifBody  = $data['body'] ?? null;
                    $notifUrl   = $data['actions'][0]['url'] ?? null;

                    if ($notifTitle !== $title || $notifUrl !== $viewUrl) {
                        return false;
                    }

                    return $matchUrlOnly || $notifBody === $body;
                })
                ->each->delete();
        }
    }

    /**
     * 1. إشعار الأدمن عند تسجيل حساب جديد (باحث عن عمل / شركة)
     */
    public static function notifyNewUserRegistered(User $user): void
    {
        $admins = static::getAdmins();
        if ($admins->isEmpty()) return;

        if ($user->isCompany()) {
            $user->load('company');
            $companyName = $user->company?->company_name ?? $user->name ?? 'شركة جديدة';
            $contact = $user->phone ?: ($user->email ?: 'غير متوفر');
            $title = 'تسجيل حساب شركة جديد 🏢';
            $body = "قامت الشركة ({$companyName}) بالانضمام للمنصة.\n📱 الهاتف / البريد: {$contact}";
            $color = 'info';
            $icon = 'heroicon-o-building-office-2';

            $viewUrl = $user->company 
                ? CompanyResource::getUrl('view', ['record' => $user->company->id])
                : UserResource::getUrl('view', ['record' => $user->id]);
        } else {
            $candidateName = $user->name ?? 'مرشح جديد';
            $contact = $user->phone ?: ($user->email ?: 'غير متوفر');
            $title = 'تسجيل حساب باحث عن عمل جديد 👤';
            $body = "قام الباحث عن العمل ({$candidateName}) بالانضمام للمنصة.\n📱 الهاتف / البريد: {$contact}";
            $color = 'success';
            $icon = 'heroicon-o-user-plus';

            $profileId = $user->profile()->value('id');
            $viewUrl = $profileId
                ? UserProfileResource::getUrl('view', ['record' => $profileId])
                : DocumentResource::getUrl('view', ['record' => $user->id]);
        }

        static::removeUnreadDuplicates($admins, $title, $viewUrl, $body);

        Notification::make()
            ->title($title)
            ->body($body)
            ->icon($icon)
            ->color($color)
            ->actions([
                Action::make('view_details')
                    ->label('عرض التفاصيل 👁️')
                    ->button()
                    ->url($viewUrl),
            ])
            ->sendToDatabase($admins);
    }

    /**
     * 2. إشعار الأدمن عند رفع / تحديث المستندات والوثائق (إشعار موحد يوضح المرفوع والمتبقي)
     */
    public static function notifyDocumentUploaded(User $user): void
    {
        $admins = static::getAdmins();
        if ($admins->isEmpty()) return;

        $user->load(['documents', 'video']);

        $docTypesMap = [
            'cv'             => 'السيرة الذاتية (CV)',
            'national_id'    => 'الهوية الوطنية',
            'passport'       => 'جواز السفر',
            'personal_photo' => 'صورة شخصية',
        ];

        $uploadedList = [];
        $existingDocTypes = [];

        foreach ($user->documents as $doc) {
            $existingDocTypes[] = $doc->document_type;
            $uploadedList[] = $docTypesMap[$doc->document_type] ?? $doc->document_type;
        }

        if ($user->video) {
            $existingDocTypes[] = 'video';
            $uploadedList[] = 'الفيديو التعريفي 🎥';
        }

        $allRequired = ['cv', 'national_id', 'passport', 'personal_photo', 'video'];
        $missingList = [];

        foreach ($allRequired as $req) {
            if (!in_array($req, $existingDocTypes)) {
                $missingList[] = match ($req) {
                    'cv'             => 'السيرة الذاتية (CV)',
                    'national_id'    => 'الهوية الوطنية',
                    'passport'       => 'جواز السفر',
                    'personal_photo' => 'صورة شخصية',
                    'video'          => 'الفيديو التعريفي 🎥',
                    default          => $req,
                };
            }
        }

        $uploadedText = !empty($uploadedList) ? implode(' - ', $uploadedList) : 'لا يوجد وثائق مرفوعة';
        $missingText  = !empty($missingList)  ? implode(' - ', $missingList)  : '✅ تم إكمال كافة الوثائق المطلوبة';

        $candidateName = $user->name ?? ($user->phone ?: ($user->email ?? 'مرشح'));
        $contact = $user->phone ?: ($user->email ?: 'غير متوفر');
        $title = 'تحديث مستندات ووثائق المرشح 📄';
        $body = "👤 المرشح: {$candidateName} | 📱 التواصل: {$contact}\n"
              . "📌 الوثائق المرفوعة: {$uploadedText}\n"
              . "⏳ الوثائق المتبقية / المفقودة: {$missingText}";

        $profileId = $user->profile()->value('id');
        $viewUrl = $profileId
            ? UserProfileResource::getUrl('view', ['record' => $profileId])
            : DocumentResource::getUrl('view', ['record' => $user->id]);

        static::removeUnreadDuplicates($admins, $title, $viewUrl, matchUrlOnly: true);

        Notification::make()
            ->title($title)
            ->body($body)
            ->icon('heroicon-o-document-check')
            ->color('warning')
            ->actions([
                Action::make('view_details')
                    ->label('عرض التفاصيل 👁️')
                    ->button()
                    ->url($viewUrl),
            ])
            ->sendToDatabase($admins);
    }

    /**
     * 3. إشعار الأدمن عند حذف حساب
     */
    public static function notifyAccountDeleted(User $user): void
    {
        $admins = static::getAdmins();
        if ($admins->isEmpty()) return;

        $typeLabel = $user->isCompany() ? 'شركة' : 'باحث عن عمل';
        $name = $user->isCompany() ? ($user->company?->company_name ?? $user->name) : $user->name;

        $contact = $user->phone ?: ($user->email ?: 'غير متوفر');
        $title = 'حذف حساب من المنصة ❌';
        $body = "قام حساب ({$typeLabel}: {$name}) بحذف حسابه نهائياً من المنصة.\n📱 الهاتف / البريد: {$contact}";

        $viewUrl = UserResource::getUrl('index');

        static::removeUnreadDuplicates($admins, $title, $viewUrl, $body);

        Notification::make()
            ->title($title)
            ->body($body)
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->actions([
                Action::make('view_details')
                    ->label('عرض القائمة 👁️')
                    ->button()
                    ->url($viewUrl),
            ])
            ->sendToDatabase($admins);
    }

    /**
     * 4. إشعار الأدمن عند إرسال طلب تواصل من شركة لمرشح
     */
    public static function notifyContactRequestSent(Application $application): void
    {
        $admins = static::getAdmins();
        if ($admins->isEmpty()) return;

        $application->load(['company.user', 'candidateProfile.user']);

        $company = $application->company;
        $companyUser = $company?->user;
        $companyName = $company?->company_name ?? $companyUser?->name ?? 'غير محدد';
        $companyPhone = $companyUser?->phone ?? 'لا يوجد هاتف';

        $candidateProfile = $application->candidateProfile;
        $candidateUser = $candidateProfile?->user;
        $candidateName = $candidateUser?->name ?? 'غير محدد';
        $candidatePhone = $candidateUser?->phone ?? 'لا يوجد هاتف';

        $notesText = !empty($application->notes) ? $application->notes : 'لا يوجد ملاحظات';

        $isCandidateInitiated = ($application->initiated_by ?? 'company') === 'candidate';
        $title = $isCandidateInitiated
            ? 'طلب تقديم جديد من باحث عن عمل لشركة 📩'
            : 'طلب تواصل جديد من شركة لمرشح 💼';
        $body = $isCandidateInitiated
            ? "👤 الباحث عن العمل: {$candidateName} (📱 هاتف: {$candidatePhone})\n"
              . "🏢 الشركة المستلمة: {$companyName} (📱 هاتف: {$companyPhone})\n"
              . "📝 الملاحظات: {$notesText}"
            : "🏢 الشركة: {$companyName} (📱 هاتف: {$companyPhone})\n"
              . "👤 الباحث عن العمل: {$candidateName} (📱 هاتف: {$candidatePhone})\n"
              . "📝 الملاحظات: {$notesText}";

        $viewUrl = $application->candidate_profile_id
            ? UserProfileResource::getUrl('view', ['record' => $application->candidate_profile_id])
            : ApplicationResource::getUrl('view', ['record' => $application->id]);

        static::removeUnreadDuplicates($admins, $title, $viewUrl, $body);

        Notification::make()
            ->title($title)
            ->body($body)
            ->icon('heroicon-o-briefcase')
            ->color('primary')
            ->actions([
                Action::make('view_details')
                    ->label('عرض التفاصيل 👁️')
                    ->button()
                    ->url($viewUrl),
            ])
            ->sendToDatabase($admins);
    }
}
