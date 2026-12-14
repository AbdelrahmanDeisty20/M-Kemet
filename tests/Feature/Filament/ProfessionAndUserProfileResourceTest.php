<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Professions\Pages\CreateProfession;
use App\Filament\Resources\Professions\Pages\EditProfession;
use App\Filament\Resources\Professions\Pages\ListProfessions;
use App\Filament\Resources\Professions\Pages\ViewProfession;
use App\Filament\Resources\UserProfiles\Pages\CreateUserProfile;
use App\Filament\Resources\UserProfiles\Pages\EditUserProfile;
use App\Filament\Resources\UserProfiles\Pages\ListUserProfiles;
use App\Filament\Resources\UserProfiles\Pages\ViewUserProfile;
use App\Filament\Widgets\LatestCandidatesWidget;
use App\Models\Application;
use App\Models\AppNotification;
use App\Models\Bookmark;
use App\Models\Company;
use App\Models\Country;
use App\Models\Document;
use App\Models\ExperienceLevel;
use App\Models\Gender;
use App\Models\Profession;
use App\Models\Qualification;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Video;
use App\Services\AdminNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProfessionAndUserProfileResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);

        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'phone' => '+201000000001',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => bcrypt('password'),
        ]);
        $this->admin->assignRole($role);

        $this->actingAs($this->admin);
    }

    public function test_user_profile_filament_pages_and_dashboard_widget_render_with_profession_title_ar(): void
    {
        $profession = Profession::create([
            'title_ar' => 'مهندس برمجيات',
            'title_en' => 'Software Engineer',
            'category' => 'تكنولوجيا المعلومات',
            'is_active' => true,
        ]);

        $country = Country::create(['name_ar' => 'مصر', 'name_en' => 'Egypt', 'code' => 'EG']);
        $gender = Gender::create(['name_ar' => 'ذكر', 'name_en' => 'Male', 'code' => 'male']);
        $qualification = Qualification::create(['name_ar' => 'بكالوريوس', 'name_en' => 'Bachelor', 'code' => 'bachelor']);
        $experienceLevel = ExperienceLevel::create(['name_ar' => 'متوسط', 'name_en' => 'Mid', 'code' => 'mid']);

        $candidate = User::create([
            'name' => 'أحمد علي',
            'email' => 'candidate@example.com',
            'phone' => '+201000000002',
            'user_type' => 'candidate',
            'status' => 'active',
            'password' => bcrypt('password'),
        ]);

        $profile = UserProfile::create([
            'user_id' => $candidate->id,
            'gender_id' => $gender->id,
            'current_country_id' => $country->id,
            'qualification_id' => $qualification->id,
            'profession_id' => $profession->id,
            'experience_level_id' => $experienceLevel->id,
            'experience_years' => 3,
            'willing_to_travel' => true,
            'status' => 'pending',
        ]);

        // Exact route from the reported QueryException
        $this->get('/admin/user-profiles/create')
            ->assertOk()
            ->assertSee('مهندس برمجيات');

        $this->get('/admin/user-profiles')
            ->assertOk()
            ->assertSee('مهندس برمجيات')
            ->assertSee('بكالوريوس');

        $this->get("/admin/user-profiles/{$profile->id}")
            ->assertOk()
            ->assertSee('مهندس برمجيات')
            ->assertSee('بكالوريوس');

        $this->get("/admin/user-profiles/{$profile->id}/edit")
            ->assertOk()
            ->assertSee('مهندس برمجيات')
            ->assertSee('بكالوريوس');

        $this->get('/admin')
            ->assertOk();

        Livewire::test(LatestCandidatesWidget::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$profile])
            ->assertSee('مهندس برمجيات');

        Livewire::test(ListUserProfiles::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$profile]);

        Livewire::test(ViewUserProfile::class, ['record' => $profile->getRouteKey()])
            ->assertOk();

        Livewire::test(EditUserProfile::class, ['record' => $profile->getRouteKey()])
            ->assertOk();
    }

    public function test_can_create_user_profile_with_profession_via_filament_form(): void
    {
        $profession = Profession::create([
            'title_ar' => 'محاسب قانوني',
            'title_en' => 'Chartered Accountant',
            'category' => 'المالية',
            'is_active' => true,
        ]);

        $country = Country::create(['name_ar' => 'مصر', 'name_en' => 'Egypt', 'code' => 'EG']);

        Livewire::test(CreateUserProfile::class)
            ->fillForm([
                'user_name' => 'سارة محمود',
                'user_phone' => '+201000000003',
                'user_email' => 'sara@example.com',
                'user_password' => 'secret123',
                'current_country_id' => $country->id,
                'profession_id' => $profession->id,
                'experience_years' => 5,
                'willing_to_travel' => true,
                'status' => 'approved',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $createdUser = User::where('phone', '+201000000003')->first();
        $this->assertNotNull($createdUser);
        $this->assertSame('سارة محمود', $createdUser->name);
        $this->assertSame('sara@example.com', $createdUser->email);
        $this->assertSame('candidate', $createdUser->user_type);
        $this->assertSame('active', $createdUser->status);
        $this->assertSame($country->id, $createdUser->country_id);

        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $createdUser->id,
            'profession_id' => $profession->id,
            'experience_years' => 5,
            'status' => 'approved',
        ]);

        $createdProfile = UserProfile::where('user_id', $createdUser->id)->firstOrFail();

        Livewire::test(EditUserProfile::class, ['record' => $createdProfile->getRouteKey()])
            ->fillForm([
                'user_name' => 'سارة محمود المعدل',
                'user_phone' => '+201000000099',
                'experience_years' => 6,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('سارة محمود المعدل', $createdUser->fresh()->name);
        $this->assertSame('+201000000099', $createdUser->fresh()->phone);
        $this->assertSame(6, (int) $createdProfile->fresh()->experience_years);

        // Creating a candidate via admin form with email only (phone = null)
        Livewire::test(CreateUserProfile::class)
            ->fillForm([
                'user_name'          => 'حسام بدون هاتف',
                'user_phone'         => null,
                'user_email'         => 'hossam_no_phone@example.com',
                'current_country_id' => $country->id,
                'profession_id'      => $profession->id,
                'status'             => 'pending',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $emailOnlyUser = User::where('email', 'hossam_no_phone@example.com')->first();
        $this->assertNotNull($emailOnlyUser);
        $this->assertNull($emailOnlyUser->phone);
    }

    public function test_profession_filament_pages_and_crud_work_with_title_ar_and_title_en(): void
    {
        $profession = Profession::create([
            'title_ar' => 'طبيب عام',
            'title_en' => 'General Practitioner',
            'category' => 'الطب',
            'is_active' => true,
        ]);

        $this->get('/admin/professions')
            ->assertOk()
            ->assertSee('طبيب عام')
            ->assertSee('General Practitioner');

        $this->get('/admin/professions/create')->assertOk();

        $this->get("/admin/professions/{$profession->id}")
            ->assertOk()
            ->assertSee('طبيب عام')
            ->assertSee('General Practitioner');

        $this->get("/admin/professions/{$profession->id}/edit")
            ->assertOk()
            ->assertSee('طبيب عام');

        Livewire::test(ListProfessions::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$profession]);

        Livewire::test(ViewProfession::class, ['record' => $profession->getRouteKey()])
            ->assertOk();

        Livewire::test(EditProfession::class, ['record' => $profession->getRouteKey()])
            ->assertOk();

        Livewire::test(CreateProfession::class)
            ->fillForm([
                'title_ar' => 'مهندس مدني',
                'title_en' => 'Civil Engineer',
                'category' => 'الهندسة',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('professions', [
            'title_ar' => 'مهندس مدني',
            'title_en' => 'Civil Engineer',
            'category' => 'الهندسة',
        ]);
    }

    public function test_user_profiles_list_has_status_tabs_and_full_candidate_deletion(): void
    {
        Storage::fake('public');
        Storage::fake('private');

        $profession = Profession::create(['title_ar' => 'سباك', 'title_en' => 'Plumber', 'category' => 'Crafts']);
        $country = Country::create(['name_ar' => 'مصر', 'name_en' => 'Egypt', 'code' => 'EG']);
        $company = Company::create(['company_name' => 'شركة البناء', 'profession_id' => $profession->id, 'country_id' => $country->id]);

        $approvedUser = User::create([
            'name' => 'سعيد المعتمد', 'email' => 'approved_tab@test.com', 'phone' => '+201077777771',
            'user_type' => 'candidate', 'status' => 'active', 'password' => bcrypt('password'),
        ]);
        $approvedProfile = UserProfile::create(['user_id' => $approvedUser->id, 'profession_id' => $profession->id, 'status' => 'approved']);

        $pendingUser = User::create([
            'name' => 'يوسف المنتظر', 'email' => 'pending_tab@test.com', 'phone' => '+201077777772',
            'user_type' => 'candidate', 'status' => 'active', 'password' => bcrypt('password'),
        ]);
        $pendingProfile = UserProfile::create(['user_id' => $pendingUser->id, 'profession_id' => $profession->id, 'status' => 'pending']);

        $rejectedUser = User::create([
            'name' => 'تامر المرفوض', 'email' => 'rejected_tab@test.com', 'phone' => '+201077777773',
            'user_type' => 'candidate', 'status' => 'active', 'password' => bcrypt('password'),
        ]);
        $rejectedProfile = UserProfile::create(['user_id' => $rejectedUser->id, 'profession_id' => $profession->id, 'status' => 'rejected', 'rejection_reason' => 'Incomplete']);

        $docPath = UploadedFile::fake()->image('id.jpg')->store('documents/national_ids', 'private');
        $doc = Document::create([
            'user_id' => $rejectedUser->id, 'document_type' => 'national_id', 'file_path' => $docPath, 'disk' => 'private', 'is_approved' => false,
        ]);

        $videoPath = UploadedFile::fake()->create('intro.mp4', 100, 'video/mp4')->store('videos', 'public');
        $video = Video::create([
            'user_id' => $rejectedUser->id, 'video_path' => $videoPath, 'status' => 'pending',
        ]);

        $application = Application::create([
            'company_id' => $company->id, 'candidate_profile_id' => $rejectedProfile->id, 'status' => 'pending',
        ]);

        $notification = AppNotification::create([
            'user_id' => $rejectedUser->id, 'title_ar' => 'تنبيه', 'title_en' => 'Alert', 'message_ar' => 'نص', 'message_en' => 'Text', 'type' => 'general',
        ]);

        $bookmark = Bookmark::create(['user_id' => $this->admin->id, 'candidate_id' => $rejectedUser->id]);

        // Status Tabs filtering & Pending tab count badge
        $tabsComponent = Livewire::test(ListUserProfiles::class)
            ->assertCanSeeTableRecords([$approvedProfile, $pendingProfile, $rejectedProfile])
            ->set('activeTab', 'approved')
            ->assertCanSeeTableRecords([$approvedProfile])
            ->assertCanNotSeeTableRecords([$pendingProfile, $rejectedProfile])
            ->set('activeTab', 'pending')
            ->assertCanSeeTableRecords([$pendingProfile])
            ->assertCanNotSeeTableRecords([$approvedProfile, $rejectedProfile])
            ->set('activeTab', 'rejected')
            ->assertCanSeeTableRecords([$rejectedProfile])
            ->assertCanNotSeeTableRecords([$approvedProfile, $pendingProfile]);

        $pendingTab = $tabsComponent->instance()->getCachedTabs()['pending'];
        $this->assertSame('1', $pendingTab->getBadge());
        $this->assertSame('warning', $pendingTab->getBadgeColor());

        // Delete row action next to Edit deletes candidate, user account, docs, video, applications, notifications, and bookmarks
        Livewire::test(ListUserProfiles::class)
            ->callTableAction('delete', $rejectedProfile)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('user_profiles', ['id' => $rejectedProfile->id]);
        $this->assertDatabaseMissing('users', ['id' => $rejectedUser->id]);
        $this->assertDatabaseMissing('documents', ['id' => $doc->id]);
        $this->assertDatabaseMissing('videos', ['id' => $video->id]);
        $this->assertDatabaseMissing('applications', ['id' => $application->id]);
        $this->assertDatabaseMissing('app_notifications', ['id' => $notification->id]);
        $this->assertDatabaseMissing('bookmarks', ['id' => $bookmark->id]);

        Storage::disk('private')->assertMissing($docPath);
        Storage::disk('public')->assertMissing($videoPath);
    }

    public function test_candidate_cannot_be_approved_without_uploaded_files_and_admin_notifications_are_not_duplicated(): void
    {
        Storage::fake('public');
        Storage::fake('private');

        $candidate = User::create([
            'name'      => 'خالد بدون ملفات',
            'email'     => 'khaled_nofiles@example.com',
            'phone'     => '+201088887777',
            'user_type' => 'candidate',
            'status'    => 'active',
            'password'  => bcrypt('password'),
        ]);

        $profile = UserProfile::create([
            'user_id' => $candidate->id,
            'status'  => 'pending',
        ]);

        // 1. Without any uploaded documents or video: approve_all is disabled while reject_partial remains enabled with reason,
        // and EditUserProfile blocks approved while allowing rejection with reason
        Livewire::test(ViewUserProfile::class, ['record' => $profile->id])
            ->assertActionDisabled('approve_all')
            ->assertActionEnabled('reject_partial');

        Livewire::test(EditUserProfile::class, ['record' => $profile->getRouteKey()])
            ->fillForm([
                'status' => 'approved',
            ])
            ->call('save')
            ->assertHasFormErrors(['status']);

        Livewire::test(ViewUserProfile::class, ['record' => $profile->id])
            ->callAction('reject_partial', data: [
                'profile_reason' => 'يرجى رفع المستندات المطلوبة للمراجعة',
            ])
            ->assertRedirect();

        $this->assertSame('rejected', $profile->fresh()->status);
        $this->assertSame('يرجى رفع المستندات المطلوبة للمراجعة', $profile->fresh()->rejection_reason);

        // Reset back to pending before testing uploads and approval
        $profile->update(['status' => 'pending', 'rejection_reason' => null]);

        // 2. Uploading multiple files for the same candidate via API sends ONLY 1 unified unread dashboard notification
        auth()->guard('web')->logout();
        $this->app['auth']->forgetGuards();
        $token = $candidate->createToken('auth_token')->plainTextToken;

        $this->withToken($token)->postJson('/api/candidate/documents', [
            'document_type' => 'personal_photo',
            'file'          => UploadedFile::fake()->image('photo.jpg', 100, 100),
        ])->assertOk();

        $this->withToken($token)->postJson('/api/candidate/documents', [
            'document_type' => 'national_id',
            'file'          => UploadedFile::fake()->image('id.jpg', 200, 150),
        ])->assertOk();

        $this->withToken($token)->postJson('/api/candidate/video', [
            'video'            => UploadedFile::fake()->create('intro.mp4', 200, 'video/mp4'),
            'duration_seconds' => 30,
        ])->assertOk();

        $this->withoutToken();
        $this->app['auth']->forgetGuards();
        \Illuminate\Support\Facades\Auth::shouldUse('web');
        $this->actingAs($this->admin, 'web');

        // Admin should have 1 unified unread document-update notification (not 3 duplicate rows)
        $this->assertSame(1, $this->admin->unreadNotifications()->count());
        $latestData = $this->admin->unreadNotifications()->first()->data;
        $this->assertStringContainsString('صورة شخصية', $latestData['body']);
        $this->assertStringContainsString('الهوية الوطنية', $latestData['body']);
        $this->assertStringContainsString('الفيديو التعريفي', $latestData['body']);

        // 3. Now that files exist, both approve_all and reject_partial are enabled and approve_all succeeds
        Livewire::test(ViewUserProfile::class, ['record' => $profile->id])
            ->assertActionEnabled('approve_all')
            ->assertActionEnabled('reject_partial')
            ->callAction('approve_all')
            ->assertRedirect();

        $this->assertSame('approved', $profile->fresh()->status);

        // 4. Duplicate contact request notifications with identical content do not duplicate unread alerts
        $companyA = Company::create(['company_name' => 'شركة ألف', 'status' => 'approved']);
        $companyB = Company::create(['company_name' => 'شركة باء', 'status' => 'approved']);

        $appA = Application::create([
            'company_id'           => $companyA->id,
            'candidate_profile_id' => $profile->id,
            'initiated_by'         => 'candidate',
            'status'               => 'pending',
        ]);
        $appB = Application::create([
            'company_id'           => $companyB->id,
            'candidate_profile_id' => $profile->id,
            'initiated_by'         => 'candidate',
            'status'               => 'pending',
        ]);

        // Calling notifyContactRequestSent twice for appA stays deduplicated; appB adds a 2nd distinct notification
        AdminNotificationService::notifyContactRequestSent($appA);
        AdminNotificationService::notifyContactRequestSent($appA);
        AdminNotificationService::notifyContactRequestSent($appB);

        // Total unread = 1 doc upload + 2 distinct contact requests = 3 (not 4+)
        $this->assertSame(3, $this->admin->unreadNotifications()->count());

        // 5. Deleting all documents from an approved candidate resets status to pending,
        // removes "تم قبوله", and restores approve_all / reject_partial in locked (disabled) state
        Livewire::test(ViewUserProfile::class, ['record' => $profile->id])
            ->assertActionVisible('status_approved_badge')
            ->assertActionHidden('approve_all')
            ->assertActionHidden('reject_partial')
            ->callAction('delete_documents')
            ->assertRedirect();

        $freshProfile = $profile->fresh();
        $this->assertSame('pending', $freshProfile->status);
        $this->assertNull($freshProfile->rejection_reason);
        $this->assertFalse($freshProfile->hasUploadedFiles());

        Livewire::test(ViewUserProfile::class, ['record' => $profile->id])
            ->assertActionHidden('status_approved_badge')
            ->assertActionHidden('status_rejected_badge')
            ->assertActionHidden('reopen_review')
            ->assertActionHidden('delete_documents')
            ->assertActionVisible('approve_all')
            ->assertActionDisabled('approve_all')
            ->assertActionVisible('reject_partial')
            ->assertActionEnabled('reject_partial');
    }

    public function test_admin_can_download_single_image_and_all_candidate_images_as_pdf(): void
    {
        Storage::fake('public');
        Storage::fake('private');

        $candidate = User::create([
            'name'      => 'طارق عبدالله',
            'email'     => 'tarek_pdf@example.com',
            'phone'     => '+201077776666',
            'user_type' => 'candidate',
            'status'    => 'active',
            'password'  => bcrypt('password'),
        ]);

        $profile = UserProfile::create([
            'user_id' => $candidate->id,
            'status'  => 'pending',
        ]);

        // Empty candidate: batch PDF button is hidden and endpoint returns 404
        $this->get("/admin/user-profiles/{$profile->id}")
            ->assertOk()
            ->assertDontSee('تحميل جميع الصور PDF');

        $this->get("/admin/user-profiles/{$profile->id}/images-pdf")
            ->assertNotFound();

        // Store JPEG, WebP, and PDF CV documents across public & private disks
        $photoPath = UploadedFile::fake()->image('photo.jpg', 120, 120)->store('documents/personal_photos', 'public');
        $img = imagecreatetruecolor(80, 60);
        ob_start();
        imagewebp($img, null, 80);
        $webpBytes = ob_get_clean();
        imagedestroy($img);
        $idPath = 'documents/national_ids/id_card.webp';
        Storage::disk('private')->put($idPath, $webpBytes);

        $cvPath = UploadedFile::fake()->create('cv.pdf', 30, 'application/pdf')->store('documents/cvs', 'private');

        $photoDoc = Document::create([
            'user_id'       => $candidate->id,
            'document_type' => 'personal_photo',
            'file_path'     => $photoPath,
            'disk'          => 'public',
            'is_approved'   => false,
        ]);

        $idDoc = Document::create([
            'user_id'       => $candidate->id,
            'document_type' => 'national_id',
            'file_path'     => $idPath,
            'disk'          => 'private',
            'is_approved'   => false,
        ]);

        Document::create([
            'user_id'       => $candidate->id,
            'document_type' => 'cv',
            'file_path'     => $cvPath,
            'disk'          => 'private',
            'is_approved'   => false,
        ]);

        // Candidate view renders single-image PDF link and batch "All Images PDF" button without SPA wire:navigate interception
        $viewResponse = $this->get("/admin/user-profiles/{$profile->id}");
        $viewResponse->assertOk()
            ->assertSee('تحميل PDF')
            ->assertSee('تحميل جميع الصور PDF')
            ->assertSee(route('admin.documents.pdf', $photoDoc))
            ->assertSee(route('admin.documents.pdf', $idDoc))
            ->assertSee(route('admin.user-profiles.images-pdf', $profile));

        $batchUrl = route('admin.user-profiles.images-pdf', $profile);
        $singleUrl = route('admin.documents.pdf', $photoDoc);
        $this->assertFalse(\Filament\Support\Facades\FilamentView::hasSpaMode($batchUrl));
        $this->assertFalse(\Filament\Support\Facades\FilamentView::hasSpaMode($singleUrl));

        $html = $viewResponse->getContent();
        $this->assertMatchesRegularExpression('/<a[^>]*href="' . preg_quote($batchUrl, '/') . '"[^>]*download="candidate_' . $profile->id . '_documents\.pdf"/s', $html);
        $this->assertDoesNotMatchRegularExpression('/<a[^>]*href="' . preg_quote($batchUrl, '/') . '"[^>]*wire:navigate/s', $html);

        // Rendered PDF template puts Arabic label right beside the image
        $renderedHtml = view('pdf.candidate-documents', [
            'isRtl'           => true,
            'isBatch'         => true,
            'candidateName'   => $candidate->name,
            'candidatePhone'  => $candidate->phone,
            'candidateEmail'  => $candidate->email,
            'professionTitle' => null,
            'items'           => [
                ['label' => 'الصورة الشخصية', 'src' => '/tmp/photo.jpg'],
                ['label' => 'الهوية الوطنية', 'src' => '/tmp/id.webp'],
            ],
        ])->render();
        $this->assertStringContainsString('الصورة الشخصية:', $renderedHtml);
        $this->assertStringContainsString('الهوية الوطنية:', $renderedHtml);

        // Admin downloads single JPEG document as PDF
        $singlePhotoPdf = $this->get("/admin/documents/{$photoDoc->id}/pdf");
        $singlePhotoPdf->assertOk();
        $this->assertSame('application/pdf', $singlePhotoPdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $singlePhotoPdf->getContent());

        // Admin downloads WebP private ID document converted cleanly to PDF
        $singleIdPdf = $this->get("/admin/documents/{$idDoc->id}/pdf");
        $singleIdPdf->assertOk();
        $this->assertSame('application/pdf', $singleIdPdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $singleIdPdf->getContent());

        // Admin downloads all candidate images combined into one PDF
        $batchPdf = $this->get("/admin/user-profiles/{$profile->id}/images-pdf");
        $batchPdf->assertOk();
        $this->assertSame('application/pdf', $batchPdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $batchPdf->getContent());

        // Non-admin user cannot download candidate PDFs
        $this->actingAs($candidate, 'web');
        $this->get("/admin/documents/{$photoDoc->id}/pdf")->assertForbidden();
        $this->get("/admin/user-profiles/{$profile->id}/images-pdf")->assertForbidden();
    }
}
