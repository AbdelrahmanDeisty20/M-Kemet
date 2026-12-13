<?php

namespace Tests\Feature\API;

use App\Models\Application;
use App\Models\AppNotification;
use App\Models\Company;
use App\Models\Country;
use App\Models\Document;
use App\Models\Gender;
use App\Models\Profession;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CandidateApplyToCompanyTest extends TestCase
{
    use RefreshDatabase;

    private User $companyUser;
    private Company $company;
    private Company $secondCompany;
    private User $candidateUser;
    private UserProfile $candidateProfile;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $country = Country::create([
            'name_ar' => 'مصر',
            'name_en' => 'Egypt',
            'code'    => 'EG',
        ]);

        $profession = Profession::create([
            'title_ar' => 'مهندس مدني',
            'title_en' => 'Civil Engineer',
            'category' => 'الهندسة',
            'is_active'=> true,
        ]);

        $gender = Gender::create([
            'name_ar' => 'ذكر',
            'name_en' => 'Male',
            'code'    => 'male',
        ]);

        $this->admin = User::create([
            'name'      => 'Admin',
            'email'     => 'admin.apply@example.com',
            'phone'     => '+201000000001',
            'password'  => Hash::make('Admin123#'),
            'user_type' => 'admin',
            'status'    => 'active',
        ]);

        $this->companyUser = User::create([
            'name'      => 'مدير التوظيف',
            'email'     => 'company.apply@example.com',
            'phone'     => '+201000000010',
            'password'  => Hash::make('Password123#'),
            'user_type' => 'company',
            'status'    => 'active',
        ]);

        $this->company = Company::create([
            'user_id'       => $this->companyUser->id,
            'company_name'  => 'شركة الدلتا الهندسية',
            'profession_id' => $profession->id,
            'country_id'    => $country->id,
            'status'        => 'approved',
        ]);

        $this->secondCompany = Company::create([
            'user_id'       => null,
            'company_name'  => 'شركة الفجر للإنشاءات',
            'profession_id' => $profession->id,
            'country_id'    => $country->id,
            'status'        => 'approved',
        ]);

        $this->candidateUser = User::create([
            'name'       => 'عمر خالد',
            'email'      => 'omar.candidate@example.com',
            'phone'      => '+201000000020',
            'country_id' => $country->id,
            'password'   => Hash::make('Password123#'),
            'user_type'  => 'candidate',
            'status'     => 'active',
        ]);

        $this->candidateProfile = UserProfile::create([
            'user_id'            => $this->candidateUser->id,
            'gender_id'          => $gender->id,
            'current_country_id' => $country->id,
            'profession_id'      => $profession->id,
            'birth_date'         => '1996-02-14',
            'status'             => 'approved',
        ]);
    }

    private function seedAllRequiredDocumentsAndVideo(bool $approved = true): void
    {
        foreach (UserProfile::REQUIRED_DOCUMENT_TYPES as $type) {
            Document::create([
                'user_id'       => $this->candidateUser->id,
                'document_type' => $type,
                'file_path'     => "documents/{$type}s/sample.jpg",
                'disk'          => $type === 'personal_photo' ? 'public' : 'private',
                'is_approved'   => $approved,
            ]);
        }

        Video::create([
            'user_id'          => $this->candidateUser->id,
            'video_path'       => 'videos/intro.mp4',
            'duration_seconds' => 40,
            'status'           => $approved ? 'approved' : 'pending',
        ]);
    }

    public function test_route_permissions_and_renamed_my_applications_endpoint(): void
    {
        // Unauthenticated blocked
        $this->postJson("/api/candidate/companies/{$this->company->id}/apply")->assertStatus(401);
        $this->getJson('/api/candidate/my-applications')->assertStatus(401);

        // Old endpoint was renamed to /api/candidate/my-applications
        $this->actingAs($this->candidateUser, 'sanctum')
            ->getJson('/api/candidate/contact-requests')
            ->assertStatus(404);

        // Company accounts cannot use candidate routes
        $this->actingAs($this->companyUser, 'sanctum')
            ->postJson("/api/candidate/companies/{$this->company->id}/apply")
            ->assertStatus(403);

        // Unapproved or nonexistent company returns 404
        $pendingCompany = Company::create([
            'company_name' => 'شركة غير معتمدة',
            'status'       => 'pending',
        ]);
        $this->actingAs($this->candidateUser, 'sanctum')
            ->postJson("/api/candidate/companies/{$pendingCompany->id}/apply")
            ->assertStatus(404);
    }

    public function test_candidate_blocked_when_profile_or_any_document_or_video_is_pending_missing_or_rejected(): void
    {
        // 1. Approved profile with NO documents or video -> 403 + can_apply = false
        $this->actingAs($this->candidateUser, 'sanctum')
            ->getJson('/api/candidate/my-document')
            ->assertOk()
            ->assertJsonPath('data.profile.can_apply', false)
            ->assertJsonPath('data.profile.approval_status', 'approved');

        $this->actingAs($this->candidateUser, 'sanctum')
            ->postJson("/api/candidate/companies/{$this->company->id}/apply")
            ->assertStatus(403)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', __('messages.candidateApplicationNotApproved'));

        // 2. Seed all 4 documents + video, then test each gate failure
        $this->seedAllRequiredDocumentsAndVideo(true);

        // Missing video -> 403
        $video = Video::where('user_id', $this->candidateUser->id)->first();
        $video->update(['status' => 'pending']);
        $this->actingAs($this->candidateUser, 'sanctum')
            ->postJson("/api/candidate/companies/{$this->company->id}/apply")
            ->assertStatus(403)
            ->assertJsonPath('message', __('messages.candidateApplicationNotApproved'));

        // Video rejected -> 403 rejected message (also verify Arabic localization header)
        $video->update(['status' => 'rejected', 'rejection_reason' => 'صوت غير واضح']);
        $this->withHeader('Accept-Language', 'ar')
            ->actingAs($this->candidateUser, 'sanctum')
            ->postJson("/api/candidate/companies/{$this->company->id}/apply")
            ->assertStatus(403)
            ->assertJsonPath('message', 'لا يمكنك إرسال بياناتك للشركة لأن ملفك أو بعض مستنداتك مرفوضة، يرجى تعديلها وانتظار الاعتماد');
        $video->update(['status' => 'approved', 'rejection_reason' => null]);

        // One required document unapproved -> 403 (in English)
        $cvDoc = Document::where('user_id', $this->candidateUser->id)->where('document_type', 'cv')->first();
        $cvDoc->update(['is_approved' => false]);
        $this->withHeader('Accept-Language', 'en')
            ->actingAs($this->candidateUser, 'sanctum')
            ->postJson("/api/candidate/companies/{$this->company->id}/apply")
            ->assertStatus(403)
            ->assertJsonPath('message', 'You cannot send your details to a company until your profile, all required documents, and intro video are approved by the administration');

        // One required document rejected -> 403 rejected message
        $cvDoc->update(['rejection_reason' => 'ملف تالف']);
        $this->withHeader('Accept-Language', 'en')
            ->actingAs($this->candidateUser, 'sanctum')
            ->postJson("/api/candidate/companies/{$this->company->id}/apply")
            ->assertStatus(403)
            ->assertJsonPath('message', 'You cannot send your details to a company because your profile or some documents were rejected. Please update them and wait for approval');
        $cvDoc->update(['is_approved' => true, 'rejection_reason' => null]);

        // One required document missing -> 403
        $cvDoc->delete();
        $this->actingAs($this->candidateUser, 'sanctum')
            ->postJson("/api/candidate/companies/{$this->company->id}/apply")
            ->assertStatus(403)
            ->assertJsonPath('message', __('messages.candidateApplicationNotApproved'));
        Document::create([
            'user_id'       => $this->candidateUser->id,
            'document_type' => 'cv',
            'file_path'     => 'documents/cvs/sample.jpg',
            'disk'          => 'private',
            'is_approved'   => true,
        ]);

        // Profile rejected -> 403 rejected message
        $this->candidateProfile->update(['status' => 'rejected', 'rejection_reason' => 'بيانات غير مكتملة']);
        $this->actingAs($this->candidateUser, 'sanctum')
            ->getJson('/api/candidate/my-document')
            ->assertOk()
            ->assertJsonPath('data.profile.can_apply', false)
            ->assertJsonPath('data.profile.approval_status', 'rejected')
            ->assertJsonPath('data.profile.rejection_reason', 'بيانات غير مكتملة');

        $this->actingAs($this->candidateUser, 'sanctum')
            ->postJson("/api/candidate/companies/{$this->company->id}/apply")
            ->assertStatus(403)
            ->assertJsonPath('message', __('messages.candidateApplicationRejected'));

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_approved_candidate_can_apply_prevents_duplicates_and_updates_company_and_my_applications(): void
    {
        $this->seedAllRequiredDocumentsAndVideo(true);

        // Before applying: can_apply = true and companies return has_applied = false
        $this->actingAs($this->candidateUser, 'sanctum')
            ->getJson('/api/candidate/my-document')
            ->assertOk()
            ->assertJsonPath('data.profile.can_apply', true);

        $listBefore = $this->actingAs($this->candidateUser, 'sanctum')
            ->getJson('/api/companies')
            ->assertOk();
        $companiesBefore = collect($listBefore->json('data'))->keyBy('id');
        $this->assertFalse($companiesBefore[$this->company->id]['has_applied']);
        $this->assertFalse($companiesBefore[$this->secondCompany->id]['has_applied']);

        $this->actingAs($this->candidateUser, 'sanctum')
            ->getJson("/api/companies/{$this->company->id}")
            ->assertOk()
            ->assertJsonPath('data.has_applied', false);

        // Candidate submits application to company 1
        $applyRes = $this->actingAs($this->candidateUser, 'sanctum')
            ->postJson("/api/candidate/companies/{$this->company->id}/apply", [
                'notes' => 'متاح للبدء فوراً',
            ]);

        $applyRes->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', __('messages.candidateAppliedSuccessfully'))
            ->assertJsonPath('data.application.initiated_by', 'candidate')
            ->assertJsonPath('data.application.status', 'pending')
            ->assertJsonPath('data.application.notes', 'متاح للبدء فوراً');

        $this->assertDatabaseHas('applications', [
            'company_id'           => $this->company->id,
            'candidate_profile_id' => $this->candidateProfile->id,
            'initiated_by'         => 'candidate',
            'status'               => 'pending',
        ]);

        // Notification goes to company user, NOT candidate user
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->companyUser->id,
            'type'    => 'contact_request',
        ]);
        $this->assertDatabaseMissing('app_notifications', [
            'user_id' => $this->candidateUser->id,
            'type'    => 'contact_request',
        ]);

        // After applying: has_applied is true for company 1, false for company 2
        $listAfter = $this->actingAs($this->candidateUser, 'sanctum')
            ->getJson('/api/companies')
            ->assertOk();
        $companiesAfter = collect($listAfter->json('data'))->keyBy('id');
        $this->assertTrue($companiesAfter[$this->company->id]['has_applied']);
        $this->assertFalse($companiesAfter[$this->secondCompany->id]['has_applied']);

        $this->actingAs($this->candidateUser, 'sanctum')
            ->getJson("/api/companies/{$this->company->id}")
            ->assertOk()
            ->assertJsonPath('data.has_applied', true);

        // My applications returns the submitted application
        $this->actingAs($this->candidateUser, 'sanctum')
            ->getJson('/api/candidate/my-applications')
            ->assertOk()
            ->assertJsonPath('data.0.initiated_by', 'candidate')
            ->assertJsonPath('data.0.company.name', 'شركة الدلتا الهندسية');

        // Duplicate apply to the SAME company is blocked with 409
        $this->actingAs($this->candidateUser, 'sanctum')
            ->postJson("/api/candidate/companies/{$this->company->id}/apply")
            ->assertStatus(409)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', __('messages.candidateAlreadyApplied'));

        $this->assertDatabaseCount('applications', 1);

        // If company 2 already sent a contact request to the candidate, candidate cannot duplicate-apply to company 2
        Application::create([
            'company_id'           => $this->secondCompany->id,
            'candidate_profile_id' => $this->candidateProfile->id,
            'initiated_by'         => 'company',
            'status'               => 'pending',
        ]);

        $this->actingAs($this->candidateUser, 'sanctum')
            ->postJson("/api/candidate/companies/{$this->secondCompany->id}/apply")
            ->assertStatus(409)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', __('messages.candidateAlreadyApplied'));

        $this->assertDatabaseCount('applications', 2);
    }
}
