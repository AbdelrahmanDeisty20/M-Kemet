<?php

namespace Tests\Feature\Filament;

use App\Filament\Widgets\CandidateStatusChartWidget;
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
            ->assertSee('طلبات التواصل المرسلة');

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
            ->assertSee('Sent Contact Requests')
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
}
