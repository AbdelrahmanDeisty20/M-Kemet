<?php

namespace App\Services;

use App\Http\Resources\ApplicationResource;
use App\Http\Resources\CompanyRequestResource;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Company;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactRequestService
{
    use ApiResponse;

    /**
     * إرسال طلب تواصل / توظيف من شركة لباحث عن عمل
     */
    public function sendContactRequest(User $companyUser, string $candidateId, ?string $notes = null): JsonResponse
    {
        if (!$companyUser->isCompany()) {
            return $this->errorResponse(__('messages.companyOnly') ?? 'هذا الإجراء مخصص لحسابات الشركات فقط', 403);
        }

        $company = $companyUser->company;
        if (!$company) {
            return $this->errorResponse(__('messages.profileNotFound'), 404);
        }

        $candidate = User::where('user_type', 'candidate')
            ->where(function ($q) use ($candidateId) {
                $q->where('id', $candidateId)
                  ->orWhereHas('candidateProfile', function ($p) use ($candidateId) {
                      $p->where('id', $candidateId);
                  });
            })
            ->with('candidateProfile')
            ->first();

        if (!$candidate || !$candidate->candidateProfile) {
            return $this->notFoundResponse(__('messages.user_not_found'));
        }

        $candidateProfile = $candidate->candidateProfile;

        // التحقق من حالة الملف التعريفي للباحث عن عمل (منع طلب التواصل إذا كانت الحالة pending أو rejected)
        if (in_array($candidateProfile->status, ['pending', 'rejected']) || $candidateProfile->status !== 'approved') {
            return $this->errorResponse(
                __('messages.candidateNotApproved') ?? 'لا يمكن إرسال طلب تواصل لهذا الباحث عن العمل لأن حسابه غير معتمد (قيد المراجعة أو مرفوض)',
                400
            );
        }

        // Check if contact request already exists
        $existingApp = Application::where('company_id', $company->id)
            ->where('candidate_profile_id', $candidateProfile->id)
            ->first();

        if ($existingApp) {
            return $this->successResponse([
                'application'   => new ApplicationResource($existingApp->load(['company.profession', 'company.country', 'candidateProfile'])),
                'already_sent'  => true,
            ], __('messages.contactRequestAlreadySent') ?? 'تم إرسال طلب التواصل لهذا الباحث عن العمل مسبقاً');
        }

        $application = Application::create([
            'company_id'           => $company->id,
            'candidate_profile_id' => $candidateProfile->id,
            'initiated_by'         => 'company',
            'status'               => 'pending',
            'notes'                => $notes,
        ]);

        ApplicationStatusHistory::create([
            'application_id'     => $application->id,
            'status'             => 'pending',
            'changed_by_user_id' => $companyUser->id,
            'notes'              => 'إرسال طلب تواصل جديد من الشركة',
        ]);

        // إرسال إشعار للأدمن بطلب التواصل الجديد باسم الشركة ورقم هاتفها والباحث عن العمل ورقم هاتفه
        \App\Services\AdminNotificationService::notifyContactRequestSent($application);

        return $this->successResponse([
            'application'  => new ApplicationResource($application->load(['company.profession', 'company.country', 'candidateProfile'])),
            'already_sent' => false,
        ], __('messages.contactRequestSentSuccessfully') ?? 'تم إرسال طلب التواصل للباحث عن العمل بنجاح', 201);
    }

    /**
     * عرض طلبات التواصل المرسلة من الشركة (المنسقة لـ my-requests مع الريسورس الخاص)
     */
    public function getCompanyRequests(User $companyUser, Request $request): JsonResponse
    {
        if (!$companyUser->isCompany()) {
            return $this->errorResponse(__('messages.companyOnly') ?? 'هذا الإجراء مخصص لحسابات الشركات فقط', 403);
        }

        $company = $companyUser->company;
        if (!$company) {
            return $this->errorResponse(__('messages.profileNotFound'), 404);
        }

        $perPage = (int) $request->input('per_page', 10);
        $applications = Application::where('company_id', $company->id)
            ->with([
                'company',
                'candidateProfile.user.documents',
                'candidateProfile.profession',
                'candidateProfile.professions',
            ])
            ->latest()
            ->paginate($perPage);

        return $this->paginated(
            CompanyRequestResource::class,
            $applications,
            __('messages.operationSuccessful')
        );
    }

    /**
     * عرض طلبات التواصل الواردة للباحث عن عمل
     */
    public function getCandidateRequests(User $candidateUser, Request $request): JsonResponse
    {
        $profile = $candidateUser->candidateProfile;
        if (!$profile) {
            return $this->notFoundResponse(__('messages.profileNotFound'));
        }

        $perPage = (int) $request->input('per_page', 10);
        $query = Application::where('candidate_profile_id', $profile->id)
            ->with([
                'company.country',
                'company.profession',
                'candidateProfile',
            ])
            ->latest();

        if ($request->filled('initiated_by') && in_array($request->input('initiated_by'), ['company', 'candidate'], true)) {
            $query->where('initiated_by', $request->input('initiated_by'));
        }

        $applications = $query->paginate($perPage);

        return $this->paginated(
            ApplicationResource::class,
            $applications,
            __('messages.operationSuccessful')
        );
    }

    /**
     * تقديم الباحث عن عمل ببياناته ومستنداته المعتمدة إلى شركة معينة
     */
    public function applyCandidateToCompany(User $candidateUser, string $companyId, ?string $notes = null): JsonResponse
    {
        if (! $candidateUser->isCandidate()) {
            return $this->errorResponse(__('messages.candidateOnly'), 403);
        }

        if (! ctype_digit($companyId)) {
            return $this->notFoundResponse(__('messages.notFound'));
        }

        $company = Company::query()
            ->approved()
            ->find((int) $companyId);

        if (! $company) {
            return $this->notFoundResponse(__('messages.notFound'));
        }

        $candidateProfile = $candidateUser->candidateProfile()
            ->with(['documents', 'video'])
            ->first();
        if (! $candidateProfile) {
            return $this->errorResponse(__('messages.candidateApplicationNotApproved'), 403);
        }

        $eligibility = $candidateProfile->eligibilityForCompanyApplication();
        if (! $eligibility['eligible']) {
            return $this->errorResponse(__($eligibility['reason_key']), 403);
        }

        return DB::transaction(function () use ($company, $candidateProfile, $candidateUser, $notes): JsonResponse {
            $existingApplication = Application::where('company_id', $company->id)
                ->where('candidate_profile_id', $candidateProfile->id)
                ->first();

            if ($existingApplication) {
                return $this->errorResponse(__('messages.candidateAlreadyApplied'), 409);
            }

            $application = Application::create([
                'company_id'           => $company->id,
                'candidate_profile_id' => $candidateProfile->id,
                'initiated_by'         => 'candidate',
                'status'               => 'pending',
                'notes'                => $notes,
            ]);

            ApplicationStatusHistory::create([
                'application_id'     => $application->id,
                'status'             => 'pending',
                'changed_by_user_id' => $candidateUser->id,
                'notes'              => $notes ?? 'إرسال بيانات الباحث للتقديم على الشركة',
            ]);

            \App\Services\AdminNotificationService::notifyContactRequestSent($application);

            return $this->successResponse([
                'application' => new ApplicationResource($application->load(['company.profession', 'company.country', 'candidateProfile'])),
            ], __('messages.candidateAppliedSuccessfully'), 201);
        });
    }
}
