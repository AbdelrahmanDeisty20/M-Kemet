<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Resources\Companies\Pages\ViewCompany;
use App\Http\Resources\CompanyInfoResource;
use App\Http\Resources\CompanyProfileResource;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Models\Country;
use App\Models\Profession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanyResourceTest extends TestCase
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

    public function test_companies_table_has_expected_columns_and_drops_commercial_register(): void
    {
        $this->assertFalse(Schema::hasColumn('companies', 'commercial_register_number'));
        $this->assertTrue(Schema::hasColumns('companies', ['user_id', 'profession_id', 'salary', 'age', 'country_id']));
        $this->assertSame('varchar', Schema::getColumnType('companies', 'age'));
    }

    public function test_can_create_company_with_inline_user_and_string_age_range_via_filament(): void
    {
        $profession = Profession::create([
            'title_ar' => 'مهندس مدني',
            'title_en' => 'Civil Engineer',
            'category' => 'الهندسة',
            'is_active' => true,
        ]);

        $country = Country::create([
            'name_ar' => 'السعودية',
            'name_en' => 'Saudi Arabia',
            'code' => 'SA',
        ]);

        $this->get('/admin/companies/create')
            ->assertOk()
            ->assertSee('المهنة')
            ->assertSee('الراتب')
            ->assertSee('السن')
            ->assertSee('الدولة')
            ->assertSee('بيانات حساب دخول الشركة')
            ->assertDontSee('الحساب المرتبط')
            ->assertDontSee('المستخدم المسؤول')
            ->assertDontSee('رقم السجل التجاري')
            ->assertDontSee('اعتماد وتفعيل الشركة')
            ->assertDontSee('سبب الرفض');

        Livewire::test(CreateCompany::class)
            ->fillForm([
                'company_name' => 'شركة النيل للمقاولات',
                'industry' => 'المقاولات',
                'profession_id' => $profession->id,
                'salary' => 8500,
                'age' => 'من سن 20 الى سن 25',
                'country_id' => $country->id,
                'user_name' => 'مدير شركة النيل',
                'user_phone' => '+201055566677',
                'user_email' => 'nile@company.com',
                'user_password' => 'companyPass123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $companyUser = User::where('phone', '+201055566677')->first();
        $this->assertNotNull($companyUser);
        $this->assertSame('company', $companyUser->user_type);
        $this->assertSame('active', $companyUser->status);
        $this->assertSame('nile@company.com', $companyUser->email);

        $this->assertDatabaseHas('companies', [
            'user_id' => $companyUser->id,
            'company_name' => 'شركة النيل للمقاولات',
            'industry' => 'المقاولات',
            'profession_id' => $profession->id,
            'salary' => 8500,
            'age' => 'من سن 20 الى سن 25',
            'country_id' => $country->id,
            'status' => 'approved',
        ]);

        // Newly created company can immediately log in via /api/login (phone or email)
        $this->postJson('/api/login', [
            'phone' => '+201055566677',
            'password' => 'companyPass123',
        ])->assertOk()->assertJsonPath('status', true);

        $this->postJson('/api/login', [
            'email' => 'nile@company.com',
            'password' => 'companyPass123',
        ])->assertOk()->assertJsonPath('status', true);

        // Creating a company with email only (phone = null)
        Livewire::test(CreateCompany::class)
            ->fillForm([
                'company_name' => 'شركة البريد فقط',
                'profession_id' => $profession->id,
                'country_id' => $country->id,
                'user_phone' => null,
                'user_email' => 'emailonly@company.com',
                'user_password' => 'emailPass123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $emailOnlyUser = User::where('email', 'emailonly@company.com')->first();
        $this->assertNotNull($emailOnlyUser);
        $this->assertNull($emailOnlyUser->phone);

        $this->postJson('/api/login', [
            'email' => 'emailonly@company.com',
            'password' => 'emailPass123',
        ])->assertOk();
    }

    public function test_company_filament_list_view_and_edit_display_profession_salary_string_age_and_country(): void
    {
        $profession = Profession::create([
            'title_ar' => 'محاسب قانوني',
            'title_en' => 'Accountant',
            'category' => 'المالية',
            'is_active' => true,
        ]);

        $country = Country::create([
            'name_ar' => 'الإمارات',
            'name_en' => 'UAE',
            'code' => 'AE',
        ]);

        $company = Company::create([
            'user_id' => null,
            'company_name' => 'شركة الأفق',
            'industry' => 'الاستشارات',
            'profession_id' => $profession->id,
            'salary' => 12000,
            'age' => 'من 25 إلى 35',
            'country_id' => $country->id,
        ]);

        $this->get('/admin/companies')
            ->assertOk()
            ->assertSee('شركة الأفق')
            ->assertSee('محاسب قانوني')
            ->assertSee('من 25 إلى 35')
            ->assertSee('الإمارات');

        $this->get("/admin/companies/{$company->id}")
            ->assertOk()
            ->assertSee('شركة الأفق')
            ->assertSee('محاسب قانوني')
            ->assertSee('١٢٬٠٠٠')
            ->assertSee('من 25 إلى 35')
            ->assertSee('الإمارات')
            ->assertDontSee('رقم السجل التجاري')
            ->assertDontSee('حالة واعتماد الشركة');

        $this->withSession(['locale' => 'en'])
            ->get("/admin/companies/{$company->id}")
            ->assertOk()
            ->assertSee('Accountant')
            ->assertSee('12,000')
            ->assertSee('UAE');

        $this->get("/admin/companies/{$company->id}/edit")
            ->assertOk()
            ->assertSee('شركة الأفق')
            ->assertDontSee('اعتماد وتفعيل الشركة')
            ->assertDontSee('رقم السجل التجاري');

        Livewire::test(ListCompanies::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$company]);

        Livewire::test(ViewCompany::class, ['record' => $company->getRouteKey()])
            ->assertOk();

        Livewire::test(EditCompany::class, ['record' => $company->getRouteKey()])
            ->fillForm([
                'salary' => 15000,
                'age' => '30',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'salary' => 15000,
            'age' => '30',
        ]);
    }

    public function test_company_api_resources_and_endpoints_display_companies_with_new_fields(): void
    {
        app()->setLocale('ar');

        $profession1 = Profession::create([
            'title_ar' => 'طبيب عام',
            'title_en' => 'General Practitioner',
            'category' => 'الطب',
            'is_active' => true,
        ]);

        $profession2 = Profession::create([
            'title_ar' => 'مطور برمجيات',
            'title_en' => 'Software Developer',
            'category' => 'تكنولوجيا المعلومات',
            'is_active' => true,
        ]);

        $country1 = Country::create([
            'name_ar' => 'الكويت',
            'name_en' => 'Kuwait',
            'code' => 'KW',
        ]);

        $country2 = Country::create([
            'name_ar' => 'قطر',
            'name_en' => 'Qatar',
            'code' => 'QA',
        ]);

        $company1 = Company::create([
            'user_id' => null,
            'company_name' => 'مستشفى السلام',
            'industry' => 'الرعاية الصحية',
            'profession_id' => $profession1->id,
            'salary' => 20000,
            'age' => 'من سن 20 الى سن 25',
            'country_id' => $country1->id,
            'status' => 'approved',
        ])->load(['profession', 'country']);

        $company2 = Company::create([
            'user_id' => null,
            'company_name' => 'شركة التقنية',
            'industry' => 'البرمجيات',
            'profession_id' => $profession2->id,
            'salary' => 15000,
            'age' => '28',
            'country_id' => $country2->id,
            'status' => 'approved',
        ]);

        $pendingCompany = Company::create([
            'user_id' => null,
            'company_name' => 'شركة قيد المراجعة',
            'status' => 'pending',
        ]);

        $resourceData = (new CompanyResource($company1))->response()->getData(true)['data'];
        $infoData = (new CompanyInfoResource($company1))->response()->getData(true)['data'];
        $profileData = (new CompanyProfileResource($company1))->response()->getData(true)['data'];

        $this->assertSame('مستشفى السلام', $resourceData['company_name']);
        $this->assertSame('طبيب عام', $resourceData['profession']['title']);
        $this->assertSame('20000.00', $resourceData['salary']);
        $this->assertSame('من سن 20 الى سن 25', $resourceData['age']);
        $this->assertSame('الكويت', $resourceData['country']['name']);

        $this->assertSame('مستشفى السلام', $infoData['name']);
        $this->assertSame('من سن 20 الى سن 25', $infoData['age']);
        $this->assertArrayNotHasKey('commercial_register_number', $profileData);

        // Public API list endpoint
        $listResponse = $this->getJson('/api/companies', ['Accept-Language' => 'ar']);
        $listResponse->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['company_name' => 'مستشفى السلام', 'age' => 'من سن 20 الى سن 25'])
            ->assertJsonFragment(['company_name' => 'شركة التقنية', 'age' => '28'])
            ->assertJsonMissing(['company_name' => 'شركة قيد المراجعة'])
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'user_id',
                        'company_name',
                        'industry',
                        'profession_id',
                        'profession',
                        'salary',
                        'age',
                        'country_id',
                        'country',
                        'created_at',
                    ],
                ],
                'pagination' => ['current_page', 'per_page', 'total', 'last_page'],
            ]);

        // Filter by profession_id & country_id
        $this->getJson("/api/companies?profession_id={$profession1->id}&country_id={$country1->id}", ['Accept-Language' => 'ar'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.company_name', 'مستشفى السلام');

        // Public API single company endpoint
        $this->getJson("/api/companies/{$company1->id}", ['Accept-Language' => 'ar'])
            ->assertOk()
            ->assertJsonPath('data.company_name', 'مستشفى السلام')
            ->assertJsonPath('data.profession.title', 'طبيب عام')
            ->assertJsonPath('data.salary', '20000.00')
            ->assertJsonPath('data.age', 'من سن 20 الى سن 25')
            ->assertJsonPath('data.country.name', 'الكويت');

        // Non-approved or invalid ID returns 404
        $this->getJson("/api/companies/{$pendingCompany->id}")->assertStatus(404);
        $this->getJson('/api/companies/invalid-id')->assertStatus(404);
    }

    public function test_api_company_registration_works_with_updated_schema(): void
    {
        $response = $this->postJson('/api/register/company', [
            'company_name' => 'شركة البناء الحديثة',
            'phone' => '+201099887766',
            'email' => 'build@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.user.company.name', 'شركة البناء الحديثة');

        $this->assertDatabaseHas('companies', [
            'company_name' => 'شركة البناء الحديثة',
            'status' => 'approved',
        ]);
    }
}
