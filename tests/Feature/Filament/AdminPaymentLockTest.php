<?php

namespace Tests\Feature\Filament;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPaymentLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_routes_show_payment_due_page_with_logo_when_locked_while_api_stays_active(): void
    {
        config(['app.env' => 'local']);

        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        $admin = User::create([
            'name'      => 'مدير النظام',
            'email'     => 'lock_admin@example.com',
            'phone'     => '+201000000888',
            'user_type' => 'admin',
            'status'    => 'active',
            'password'  => bcrypt('password'),
        ]);
        $admin->assignRole($role);

        $company = Company::create([
            'user_id'      => null,
            'company_name' => 'شركة فعالة',
            'status'       => 'approved',
        ]);

        // 1. When locked: guest and authenticated admin both see the payment-due notice across /admin and /admin/*
        config(['app.admin_payment_locked' => true]);

        foreach (['/admin', '/admin/login', '/admin/user-profiles', '/admin/companies', '/admin/shield/roles'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('images/logo.png')
                ->assertSee('برجاء دفع باقي المستحقات لشركة الهرم الرابع بمبلغ قدره 20000 ج')
                ->assertDontSee('تسجيل الدخول');
        }

        $this->actingAs($admin, 'web');

        foreach (['/admin', '/admin/user-profiles', '/admin/companies', '/admin/shield/roles'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('images/logo.png')
                ->assertSee('برجاء دفع باقي المستحقات لشركة الهرم الرابع بمبلغ قدره 20000 ج')
                ->assertDontSee('الباحثون عن عمل');
        }

        // Livewire updates originating from an open /admin tab are blocked while locked
        $this->withHeader('Referer', 'http://localhost/admin/user-profiles')
            ->post('/livewire/update')
            ->assertForbidden();

        // Public & mobile API endpoints stay fully functional while admin is locked
        $this->getJson('/api/companies')
            ->assertOk()
            ->assertJsonFragment(['company_name' => $company->company_name]);

        // 2. When unlocked in .env (ADMIN_PAYMENT_LOCKED=false): dashboard restores immediately
        config(['app.admin_payment_locked' => false]);

        $this->get('/admin')
            ->assertOk()
            ->assertDontSee('برجاء دفع باقي المستحقات لشركة الهرم الرابع بمبلغ قدره 20000 ج')
            ->assertSee('الباحثون عن عمل');
    }
}
