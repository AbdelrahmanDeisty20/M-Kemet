<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Applications\Pages\ViewApplication;
use App\Filament\Resources\AppNotifications\AppNotificationResource;
use App\Filament\Resources\Companies\Pages\ViewCompany;
use Filament\Enums\ThemeMode;
use App\Filament\Resources\UserProfiles\Pages\ViewUserProfile;
use App\Filament\Resources\UserProfiles\UserProfileResource;
use App\Filament\Widgets\CandidateStatusChartWidget;
use Filament\Facades\Filament;
use App\Filament\Widgets\LatestCandidatesWidget;
use App\Filament\Widgets\StatsOverviewWidget;
use App\Filament\Widgets\UsersRegistrationChartWidget;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminBilingualAndAllResourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);

        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        $this->admin = User::create([
            'name'      => 'مدير النظام',
            'email'     => 'admin@example.com',
            'phone'     => '+201000000001',
            'user_type' => 'admin',
            'status'    => 'active',
            'password'  => bcrypt('password'),
        ]);
        $this->admin->assignRole($role);

        $this->actingAs($this->admin);
    }

    public function test_dashboard_and_company_pages_switch_cleanly_between_arabic_and_english(): void
    {
        $profession = Profession::create([
            'title_ar'  => 'مهندس برمجيات',
            'title_en'  => 'Software Engineer',
            'category'  => 'IT',
            'is_active' => true,
        ]);

        $country = Country::create([
            'name_ar' => 'السعودية',
            'name_en' => 'Saudi Arabia',
            'code'    => 'SA',
        ]);

        $company = Company::create([
            'user_id'      => null,
            'company_name' => 'Tech Corp',
            'industry'     => 'Software',
            'profession_id'=> $profession->id,
            'salary'       => 9000,
            'age'          => '25-35',
            'country_id'   => $country->id,
            'city'         => 'Riyadh',
            'address'      => 'Olaya',
        ]);

        // Arabic (Default) even when browser sends Accept-Language: en-US
        $this->get('/admin', ['Accept-Language' => 'en-US,en;q=0.9'])
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('الباحثون عن عمل')
            ->assertSee('إدارة المستخدمين والباحثين');

        $this->get("/admin/companies/{$company->id}", ['Accept-Language' => 'en-US,en;q=0.9'])
            ->assertOk()
            ->assertSee('مهندس برمجيات')
            ->assertSee('السعودية')
            ->assertDontSee('طلبات التواصل المرسلة');

        // Clear scoped Filament NavigationManager between requests (matches real HTTP request lifecycle)
        $this->app->forgetScopedInstances();

        // English via LanguageSwitch session
        $this->withSession(['locale' => 'en'])
            ->get('/admin')
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Job Seekers')
            ->assertSee('Users &amp; Job Seekers', false)
            ->assertDontSee('إدارة المستخدمين والباحثين');

        app()->setLocale('en');
        Livewire::test(StatsOverviewWidget::class)
            ->assertOk()
            ->assertSee('Job Seekers')
            ->assertSee('Companies');
        Livewire::test(UsersRegistrationChartWidget::class)->assertOk();
        Livewire::test(CandidateStatusChartWidget::class)->assertOk();
        Livewire::test(LatestCandidatesWidget::class)
            ->assertOk()
            ->assertSee('Latest Job Seeker Registrations');

        $this->withSession(['locale' => 'en'])
            ->get('/admin/companies/create')
            ->assertOk()
            ->assertSee('Company Identity &amp; Location', false)
            ->assertSee('Job Offer &amp; Requirements', false)
            ->assertSee('Software Engineer')
            ->assertSee('Saudi Arabia')
            ->assertDontSee('بيانات الشركة الأساسية');

        $this->withSession(['locale' => 'en'])
            ->get("/admin/companies/{$company->id}")
            ->assertOk()
            ->assertSee('Software Engineer')
            ->assertSee('Saudi Arabia')
            ->assertDontSee('Sent Contact Requests')
            ->assertDontSee('مهندس برمجيات');

        $this->app->forgetScopedInstances();

        // Switching via LanguageSwitch cookie (without session locale)
        $this->withUnencryptedCookie('filament_language_switch_locale', 'en')
            ->get('/admin/user-profiles')
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Job Seekers');
    }

    public function test_all_filament_resource_pages_render_without_errors(): void
    {
        $country = Country::create(['name_ar' => 'مصر', 'name_en' => 'Egypt', 'code' => 'EG']);
        $gender = Gender::create(['name_ar' => 'ذكر', 'name_en' => 'Male', 'code' => 'male']);
        $qualification = Qualification::create(['name_ar' => 'بكالوريوس', 'name_en' => 'Bachelor', 'code' => 'bsc']);
        $profession = Profession::create(['title_ar' => 'محاسب', 'title_en' => 'Accountant', 'category' => 'Finance']);
        $expLevel = ExperienceLevel::create(['name_ar' => 'متوسط', 'name_en' => 'Mid', 'code' => 'mid']);

        $companyUser = User::create([
            'name'       => 'Company Owner',
            'email'      => 'owner@company.test',
            'phone'      => '+201011111111',
            'country_id' => $country->id,
            'user_type'  => 'company',
            'status'     => 'active',
            'password'   => bcrypt('password'),
        ]);

        $company = Company::create([
            'user_id'       => $companyUser->id,
            'company_name'  => 'شركة النور',
            'profession_id' => $profession->id,
            'country_id'    => $country->id,
            'city'          => 'القاهرة',
            'salary'        => 7000,
            'age'           => '22-30',
        ]);

        $candidateUser = User::create([
            'name'       => 'أحمد حسن',
            'email'      => 'candidate@user.test',
            'phone'      => '+201022222222',
            'country_id' => $country->id,
            'user_type'  => 'candidate',
            'status'     => 'active',
            'password'   => bcrypt('password'),
        ]);

        $profile = UserProfile::create([
            'user_id'             => $candidateUser->id,
            'gender_id'           => $gender->id,
            'current_country_id'  => $country->id,
            'qualification_id'    => $qualification->id,
            'profession_id'       => $profession->id,
            'experience_level_id' => $expLevel->id,
            'experience_years'    => 4,
            'skills'              => ['Excel', 'Accounting'],
            'languages'           => ['Arabic', 'English'],
            'status'              => 'approved',
        ]);

        Document::create([
            'user_id'       => $candidateUser->id,
            'document_type' => 'cv',
            'file_path'     => 'cvs/sample.pdf',
            'disk'          => 'private',
            'is_approved'   => true,
        ]);

        $video = Video::create([
            'user_id'    => $candidateUser->id,
            'video_path' => 'videos/intro.mp4',
            'status'     => 'pending',
        ]);

        $application = Application::create([
            'company_id'           => $company->id,
            'candidate_profile_id' => $profile->id,
            'status'               => 'pending',
            'notes'                => 'Initial inquiry',
        ]);

        Bookmark::create([
            'user_id'      => $companyUser->id,
            'candidate_id' => $candidateUser->id,
        ]);

        $notification = AppNotification::create([
            'user_id'    => $candidateUser->id,
            'title_ar'   => 'إشعار تجريبي',
            'title_en'   => 'Test Notification',
            'message_ar' => 'رسالة تجريبية',
            'message_en' => 'Test message',
            'type'       => 'general',
        ]);

        $routes = [
            '/admin',
            '/admin/users',
            '/admin/users/create',
            "/admin/users/{$candidateUser->id}",
            "/admin/users/{$candidateUser->id}/edit",
            '/admin/user-profiles',
            '/admin/user-profiles/create',
            "/admin/user-profiles/{$profile->id}",
            "/admin/user-profiles/{$profile->id}/edit",
            '/admin/companies',
            '/admin/companies/create',
            "/admin/companies/{$company->id}",
            "/admin/companies/{$company->id}/edit",
            '/admin/documents',
            "/admin/documents/{$candidateUser->id}",
            "/admin/documents/{$candidateUser->id}/edit",
            '/admin/videos',
            '/admin/videos/create',
            "/admin/videos/{$video->id}",
            "/admin/videos/{$video->id}/edit",
            '/admin/applications',
            '/admin/applications/create',
            "/admin/applications/{$application->id}",
            "/admin/applications/{$application->id}/edit",
            '/admin/bookmarks',
            '/admin/app-notifications',
            '/admin/app-notifications/create',
            "/admin/app-notifications/{$notification->id}",
            "/admin/app-notifications/{$notification->id}/edit",
            '/admin/countries',
            '/admin/countries/create',
            "/admin/countries/{$country->id}",
            "/admin/countries/{$country->id}/edit",
            '/admin/professions',
            '/admin/professions/create',
            "/admin/professions/{$profession->id}",
            "/admin/professions/{$profession->id}/edit",
            '/admin/qualifications',
            '/admin/qualifications/create',
            "/admin/qualifications/{$qualification->id}",
            "/admin/qualifications/{$qualification->id}/edit",
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertOk();
            $this->withSession(['locale' => 'en'])->get($route)->assertOk();
        }
    }

    public function test_sidebar_hides_extra_resources_and_keeps_core_navigation(): void
    {
        $this->app->forgetScopedInstances();
        app()->setLocale('ar');

        $panel = Filament::getPanel('admin');
        $this->assertSame(ThemeMode::Light, $panel->getDefaultThemeMode());

        // Create sample records across sections and ensure ONLY unread notifications carry a red badge
        $country = Country::create(['name_ar' => 'مصر', 'name_en' => 'Egypt', 'code' => 'EG']);
        $profession = Profession::create(['title_ar' => 'مطور', 'title_en' => 'Developer', 'category' => 'IT']);
        $qualification = Qualification::create(['name_ar' => 'بكالوريوس', 'name_en' => 'Bachelor', 'code' => 'bsc']);
        $user = User::create([
            'name' => 'أحمد علي', 'email' => 'ahmed_nav@test.com', 'phone' => '+201099999999',
            'user_type' => 'candidate', 'status' => 'active', 'password' => bcrypt('password'),
        ]);
        $profile = UserProfile::create(['user_id' => $user->id, 'profession_id' => $profession->id, 'status' => 'pending']);
        Company::create(['company_name' => 'شركة أفق', 'profession_id' => $profession->id, 'country_id' => $country->id]);

        $unreadNotification = AppNotification::create([
            'user_id'    => $user->id,
            'title_ar'   => 'تنبيه غير مقروء',
            'title_en'   => 'Unread Alert',
            'message_ar' => 'تفاصيل التنبيه',
            'message_en' => 'Alert body',
            'type'       => 'general',
            'is_read'    => false,
        ]);

        $this->assertSame('1', AppNotificationResource::getNavigationBadge());
        $this->assertSame('danger', AppNotificationResource::getNavigationBadgeColor());
        $this->assertSame('1', UserProfileResource::getNavigationBadge());
        $this->assertSame('warning', UserProfileResource::getNavigationBadgeColor());

        $navItems = collect($panel->getNavigation())
            ->flatMap(fn ($group) => collect($group->getItems()));
        $navLabels = $navItems->map(fn ($item) => $item->getLabel())->values()->all();
        $badgedLabels = $navItems->filter(fn ($item) => filled($item->getBadge()))->map(fn ($item) => $item->getLabel())->values()->all();

        $this->assertSame(['الباحثون عن عمل', 'إدارة التنبيهات والإشعارات'], $badgedLabels);

        // Approving the candidate clears the pending count badge on Job Seekers
        $profile->update(['status' => 'approved']);
        $this->assertNull(UserProfileResource::getNavigationBadge());

        // Opening the unread notification marks it as read and removes the red badge
        $this->get("/admin/app-notifications/{$unreadNotification->id}")->assertOk();
        $this->assertTrue((bool) $unreadNotification->fresh()->is_read);
        $this->assertNull(AppNotificationResource::getNavigationBadge());

        $this->assertContains('الباحثون عن عمل', $navLabels);
        $this->assertContains('الشركات', $navLabels);
        $this->assertContains('إدارة التنبيهات والإشعارات', $navLabels);
        $this->assertNotContains('حسابات المستخدمين', $navLabels);
        $this->assertNotContains('الفيديوهات التعريفية', $navLabels);
        $this->assertNotContains('المستندات المرفوعة', $navLabels);
        $this->assertNotContains('طلبات التواصل والتوظيف', $navLabels);
        $this->assertNotContains('المفضلة والمحفوظات', $navLabels);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('mkemet-theme.css')
            ->assertSee('التنبيهات والإشعارات')
            ->assertDontSee('حسابات المستخدمين')
            ->assertDontSee('الفيديوهات التعريفية')
            ->assertDontSee('المستندات المرفوعة')
            ->assertDontSee('المفضلة والمحفوظات');

        $this->app->forgetScopedInstances();

        $this->withSession(['locale' => 'en'])
            ->get('/admin')
            ->assertOk()
            ->assertSee('Notifications')
            ->assertDontSee('User Accounts')
            ->assertDontSee('Intro Videos')
            ->assertDontSee('Uploaded Documents')
            ->assertDontSee('Bookmarks &amp; Saved', false);
    }

    public function test_candidate_view_handles_documents_video_moderation_and_application_status_changes(): void
    {
        $profession = Profession::create(['title_ar' => 'نجار', 'title_en' => 'Carpenter', 'category' => 'Crafts']);
        $country = Country::create(['name_ar' => 'الإمارات', 'name_en' => 'UAE', 'code' => 'AE']);

        $candidateUser = User::create([
            'name'       => 'محمود كامل',
            'email'      => 'mahmoud@test.com',
            'phone'      => '+201033333333',
            'country_id' => $country->id,
            'user_type'  => 'candidate',
            'status'     => 'active',
            'password'   => bcrypt('password'),
        ]);

        $profile = UserProfile::create([
            'user_id'            => $candidateUser->id,
            'current_country_id' => $country->id,
            'profession_id'      => $profession->id,
            'status'             => 'pending',
        ]);

        $doc = Document::create([
            'user_id'       => $candidateUser->id,
            'document_type' => 'cv',
            'file_path'     => 'cvs/mahmoud.pdf',
            'disk'          => 'private',
            'is_approved'   => false,
        ]);

        $video = Video::create([
            'user_id'    => $candidateUser->id,
            'video_path' => 'videos/mahmoud.mp4',
            'status'     => 'pending',
        ]);

        $company = Company::create([
            'user_id'       => null,
            'company_name'  => 'Gulf Builders',
            'profession_id' => $profession->id,
            'country_id'    => $country->id,
            'salary'        => 6000,
            'age'           => '22-35',
        ]);

        $application = Application::create([
            'company_id'           => $company->id,
            'candidate_profile_id' => $profile->id,
            'initiated_by'         => 'candidate',
            'status'               => 'pending',
            'notes'                => 'Waiting review',
        ]);

        // Candidate view renders video section, document section, compact cards, and ApplicationsRelationManager
        $this->get("/admin/user-profiles/{$profile->id}")
            ->assertOk()
            ->assertSee('الفيديو التعريفي للمرشح')
            ->assertSee('قائمة المستندات المرفوعة التفصيلية')
            ->assertSee('طلبات التواصل والتقديم')
            ->assertSee('طلبات من الباحثين')
            ->assertSee('Gulf Builders')
            ->assertSee($application->code)
            ->assertSee('من باحث عن عمل');

        // Company view also renders candidate-submitted applications in ApplicationsRelationManager
        $this->get("/admin/companies/{$company->id}")
            ->assertOk()
            ->assertSee('طلبات التواصل والتقديم')
            ->assertSee('طلبات من الباحثين')
            ->assertSee($application->code)
            ->assertSee('من باحث عن عمل');

        // Companies & Candidates index tables show candidate-submitted requests column
        $this->get('/admin/companies')->assertOk()->assertSee('طلبات من الباحثين');
        $this->get('/admin/user-profiles')->assertOk()->assertSee('طلبات من الباحثين');

        // Pending state: Approve & Reject decision buttons are visible; status badges are hidden
        Livewire::test(ViewUserProfile::class, ['record' => $profile->id])
            ->assertActionVisible('approve_all')
            ->assertActionVisible('reject_partial')
            ->assertActionHidden('status_approved_badge')
            ->assertActionHidden('status_rejected_badge')
            ->callAction('approve_all')
            ->assertRedirect();

        $this->assertEquals('approved', $profile->fresh()->status);
        $this->assertTrue((bool) $doc->fresh()->is_approved);
        $this->assertEquals('approved', $video->fresh()->status);

        // Approved state: shows "تم قبوله" and hides Approve/Reject buttons
        Livewire::test(ViewUserProfile::class, ['record' => $profile->id])
            ->assertActionVisible('status_approved_badge')
            ->assertActionHidden('status_rejected_badge')
            ->assertActionHidden('approve_all')
            ->assertActionHidden('reject_partial');

        $this->get("/admin/user-profiles/{$profile->id}")
            ->assertOk()
            ->assertSee('تم قبوله');

        // Candidate edits profile data via API -> returns to pending and brings decision buttons back
        \Laravel\Sanctum\Sanctum::actingAs($candidateUser);
        $this->putJson('/api/candidate/update-document', [
                'experience_years' => 6,
            ])
            ->assertOk();
        $this->app->forgetScopedInstances();
        $this->actingAs($this->admin);
        $this->get("/admin/user-profiles/{$profile->id}")
            ->assertOk()
            ->assertDontSee('تم قبوله')
            ->assertSee('اعتماد الملف');

        $this->assertEquals('pending', $profile->fresh()->status);

        // Reject Partial action from ViewUserProfile while pending
        Livewire::test(ViewUserProfile::class, ['record' => $profile->id])
            ->assertActionVisible('approve_all')
            ->assertActionVisible('reject_partial')
            ->callAction('reject_partial', data: [
                "reject_doc_{$doc->id}" => true,
                "reason_doc_{$doc->id}" => 'CV blurry',
                'reject_video'          => true,
                'reason_video'          => 'Low audio',
                'profile_reason'        => 'Please re-upload CV and video',
            ])
            ->assertRedirect();

        $this->assertEquals('rejected', $profile->fresh()->status);
        $this->assertFalse((bool) $doc->fresh()->is_approved);
        $this->assertEquals('CV blurry', $doc->fresh()->rejection_reason);
        $this->assertEquals('rejected', $video->fresh()->status);
        $this->assertEquals('Low audio', $video->fresh()->rejection_reason);

        // Rejected state: shows "تم الرفض" and hides Approve/Reject buttons
        Livewire::test(ViewUserProfile::class, ['record' => $profile->id])
            ->assertActionVisible('status_rejected_badge')
            ->assertActionHidden('status_approved_badge')
            ->assertActionHidden('approve_all')
            ->assertActionHidden('reject_partial');

        $this->get("/admin/user-profiles/{$profile->id}")
            ->assertOk()
            ->assertSee('تم الرفض');

        // Candidate uploads updated document via API -> removes "تم الرفض" and restores Approve/Reject buttons
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::fake('private');
        \Laravel\Sanctum\Sanctum::actingAs($candidateUser);
        $this->postJson('/api/candidate/documents', [
                'document_type' => 'cv',
                'file'          => \Illuminate\Http\UploadedFile::fake()->create('updated_cv.pdf', 50, 'application/pdf'),
            ])
            ->assertOk();
        $this->app->forgetScopedInstances();
        $this->actingAs($this->admin);
        $this->get("/admin/user-profiles/{$profile->id}")
            ->assertOk()
            ->assertDontSee('تم الرفض')
            ->assertSee('اعتماد الملف');

        $this->assertEquals('pending', $profile->fresh()->status);
        $this->assertNull($profile->fresh()->rejection_reason);

        Livewire::test(ViewUserProfile::class, ['record' => $profile->id])
            ->assertActionHidden('status_rejected_badge')
            ->assertActionVisible('approve_all')
            ->assertActionVisible('reject_partial');

        // Pending application in ViewApplication shows accept_request & reject_request, hides badges
        Livewire::test(ViewApplication::class, ['record' => $application->id])
            ->assertActionVisible('accept_request')
            ->assertActionVisible('reject_request')
            ->assertActionHidden('status_accepted_badge')
            ->assertActionHidden('status_rejected_badge');

        // Change Application status inside Candidate's ApplicationsRelationManager
        Livewire::test(\App\Filament\Resources\UserProfiles\RelationManagers\ApplicationsRelationManager::class, [
            'ownerRecord' => $profile,
            'pageClass'   => ViewUserProfile::class,
        ])
            ->assertTableActionVisible('change_status', $application)
            ->callTableAction('change_status', $application, [
                'status' => 'accepted',
                'notes'  => 'Interview scheduled',
            ])
            ->assertHasNoTableActionErrors()
            ->assertTableActionHidden('change_status', $application);

        $this->assertEquals('accepted', $application->fresh()->status);
        $this->assertEquals('Interview scheduled', $application->fresh()->notes);

        // Accepted ViewApplication shows "تم القبول" and hides decision buttons
        Livewire::test(ViewApplication::class, ['record' => $application->id])
            ->assertActionVisible('status_accepted_badge')
            ->assertActionHidden('accept_request')
            ->assertActionHidden('reject_request');

        $this->get("/admin/applications/{$application->id}")
            ->assertOk()
            ->assertSee('تم القبول');

        // Create second pending application to test rejecting via ViewApplication & Company's RelationManager
        $secondCompany = Company::create([
            'user_id'       => null,
            'company_name'  => 'Al-Madar Group',
            'profession_id' => $profession->id,
            'country_id'    => $country->id,
            'salary'        => 5500,
            'age'           => '24-32',
        ]);
        $secondApplication = Application::create([
            'company_id'           => $secondCompany->id,
            'candidate_profile_id' => $profile->id,
            'status'               => 'pending',
            'notes'                => 'Second inquiry',
        ]);

        // Reject via ViewApplication -> shows "تم الرفض" and hides decision buttons
        Livewire::test(ViewApplication::class, ['record' => $secondApplication->id])
            ->callAction('reject_request', data: ['notes' => 'Not matching criteria'])
            ->assertRedirect();

        $this->assertEquals('rejected', $secondApplication->fresh()->status);

        Livewire::test(ViewApplication::class, ['record' => $secondApplication->id])
            ->assertActionVisible('status_rejected_badge')
            ->assertActionHidden('accept_request')
            ->assertActionHidden('reject_request');

        // Company's ApplicationsRelationManager hides change_status on rejected/accepted rows and allows it on pending
        $thirdApplication = Application::create([
            'company_id'           => $company->id,
            'candidate_profile_id' => $profile->id,
            'status'               => 'pending',
            'notes'                => 'Third inquiry',
        ]);

        Livewire::test(\App\Filament\Resources\Companies\RelationManagers\ApplicationsRelationManager::class, [
            'ownerRecord' => $company,
            'pageClass'   => ViewCompany::class,
        ])
            ->assertTableActionHidden('change_status', $application)
            ->assertTableActionVisible('change_status', $thirdApplication)
            ->callTableAction('change_status', $thirdApplication, [
                'status' => 'rejected',
                'notes'  => 'Position filled',
            ])
            ->assertHasNoTableActionErrors()
            ->assertTableActionHidden('change_status', $thirdApplication);

        $this->assertEquals('rejected', $thirdApplication->fresh()->status);
        $this->assertEquals('Position filled', $thirdApplication->fresh()->notes);

        // Translation parity check
        $arKeys = array_keys(require lang_path('ar/admin.php'));
        $enKeys = array_keys(require lang_path('en/admin.php'));
        $this->assertSame([], array_diff($arKeys, $enKeys));
        $this->assertSame([], array_diff($enKeys, $arKeys));
    }
}
