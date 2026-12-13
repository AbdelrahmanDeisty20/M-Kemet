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

    public function test_candidate_blocked_when_profile_is_pending_or_rejected(): void
    {
        $token = $this->candidateUser->createToken('auth_token')->plainTextToken;

        // 1. Pending profile -> can_apply = false & apply returns 403
        $this->candidateProfile->update(['status' => 'pending']);

        $this->withToken($token)
            ->getJson('/api/candidate/my-document')
            ->assertOk()
            ->assertJsonPath('data.profile.can_apply', false)
            ->assertJsonPath('data.profile.approval_status', 'pending');

        $this->withHeader('Accept-Language', 'ar')
            ->withToken($token)
            ->postJson("/api/candidate/companies/{$this->company->id}/apply")
            ->assertStatus(403)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'لا يمكنك إرسال بياناتك للشركة إلا بعد مراجعة واعتماد ملفك من الإدارة');

        // 2. Rejected profile -> can_apply = false & apply returns 403 rejected message
        $this->candidateProfile->update(['status' => 'rejected', 'rejection_reason' => 'بيانات غير مكتملة']);

        $this->withHeader('Accept-Language', 'en')
            ->withToken($token)
            ->getJson('/api/candidate/my-document')
            ->assertOk()
            ->assertJsonPath('data.profile.can_apply', false)
            ->assertJsonPath('data.profile.approval_status', 'rejected')
            ->assertJsonPath('data.profile.rejection_reason', 'بيانات غير مكتملة');

        $this->withHeader('Accept-Language', 'en')
            ->withToken($token)
            ->postJson("/api/candidate/companies/{$this->company->id}/apply")
            ->assertStatus(403)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'You cannot send your details to a company because your profile was rejected. Please update your details and wait for approval');

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_approved_candidate_without_all_four_docs_can_apply_prevents_duplicates_and_sets_has_applied_via_bearer(): void
    {
        // Only national_id uploaded (no passport, no cv, no photo, no video), profile is approved
        Document::create([
            'user_id'       => $this->candidateUser->id,
            'document_type' => 'national_id',
            'file_path'     => 'documents/national_ids/sample.jpg',
            'disk'          => 'private',
            'is_approved'   => false,
        ]);

        $token = $this->candidateUser->createToken('auth_token')->plainTextToken;

        // Before applying: can_apply = true (because profile status is approved) and has_applied = false
        $this->withToken($token)
            ->getJson('/api/candidate/my-document')
            ->assertOk()
            ->assertJsonPath('data.profile.can_apply', true)
            ->assertJsonPath('data.profile.approval_status', 'approved');

        $listBefore = $this->withToken($token)
            ->getJson('/api/companies')
            ->assertOk();
        $companiesBefore = collect($listBefore->json('data'))->keyBy('id');
        $this->assertFalse($companiesBefore[$this->company->id]['has_applied']);
        $this->assertFalse($companiesBefore[$this->secondCompany->id]['has_applied']);

        $this->withToken($token)
            ->getJson("/api/companies/{$this->company->id}")
            ->assertOk()
            ->assertJsonPath('data.has_applied', false);

        // Candidate submits application to company 1 with Bearer token
        $applyRes = $this->withToken($token)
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

        // After applying: has_applied is true for company 1, false for company 2 using Authorization: Bearer token
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $listAfter = $this->withToken($token)
            ->getJson('/api/companies')
            ->assertOk();
        $companiesAfter = collect($listAfter->json('data'))->keyBy('id');
        $this->assertTrue($companiesAfter[$this->company->id]['has_applied']);
        $this->assertFalse($companiesAfter[$this->secondCompany->id]['has_applied']);

        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->withToken($token)
            ->getJson("/api/companies/{$this->company->id}")
            ->assertOk()
            ->assertJsonPath('data.has_applied', true);

        // Guest request without Bearer token returns has_applied = false
        $this->withoutToken();
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->getJson("/api/companies/{$this->company->id}")
            ->assertOk()
            ->assertJsonPath('data.has_applied', false);

        // My applications returns the submitted application
        $this->withToken($token)
            ->getJson('/api/candidate/my-applications')
            ->assertOk()
            ->assertJsonPath('data.0.initiated_by', 'candidate')
            ->assertJsonPath('data.0.company.name', 'شركة الدلتا الهندسية');

        // Duplicate apply to the SAME company is blocked with 409
        $this->withToken($token)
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

        $this->withToken($token)
            ->postJson("/api/candidate/companies/{$this->secondCompany->id}/apply")
            ->assertStatus(409)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', __('messages.candidateAlreadyApplied'));

        $this->assertDatabaseCount('applications', 2);
    }
}
