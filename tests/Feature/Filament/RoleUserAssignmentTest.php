<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Filament\Resources\Roles\RelationManagers\UsersRelationManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RoleUserAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);

        $superRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        $this->superAdmin = User::create([
            'name'      => 'مدير عام',
            'email'     => 'super_roles@example.com',
            'phone'     => '+201000000101',
            'user_type' => 'admin',
            'status'    => 'active',
            'password'  => bcrypt('password'),
        ]);
        $this->superAdmin->assignRole($superRole);

        foreach (['ViewAny:UserProfile', 'View:UserProfile', 'Update:UserProfile', 'ViewAny:Company'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->actingAs($this->superAdmin, 'web');
    }

    public function test_creating_role_can_assign_existing_admin_and_create_new_dashboard_user_with_role_permissions(): void
    {
        $existingAdmin = User::create([
            'name'      => 'إداري حالي',
            'email'     => 'existing_admin@example.com',
            'phone'     => '+201000000102',
            'user_type' => 'admin',
            'status'    => 'active',
            'password'  => bcrypt('password'),
        ]);

        // Roles list, create pages render cleanly in AR & EN
        $this->get('/admin/shield/roles')->assertOk()->assertSee('المستخدمون المعينون');
        $this->withSession(['locale' => 'en'])->get('/admin/shield/roles/create')->assertOk()->assertSee('Assign &amp; Create Role Users', false);
        $this->withSession(['locale' => 'ar'])->get('/admin/shield/roles/create')->assertOk()->assertSee('تعيين وإضافة مستخدمي الدور');

        Livewire::test(CreateRole::class)
            ->fillForm([
                'name'                  => 'candidate_reviewer',
                'guard_name'            => 'web',
                'assigned_user_ids'     => [$existingAdmin->id],
                'new_users'             => [
                    [
                        'name'     => 'مراجع جديد',
                        'email'    => 'reviewer@example.com',
                        'phone'    => null,
                        'password' => 'Secret123!',
                    ],
                ],
                \App\Filament\Resources\UserProfiles\UserProfileResource::class => ['ViewAny:UserProfile', 'View:UserProfile', 'Update:UserProfile'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $role = Role::where('name', 'candidate_reviewer')->firstOrFail();

        // Permissions synced cleanly without creating bogus permissions from user fields
        $this->assertTrue($role->hasPermissionTo('ViewAny:UserProfile'));
        $this->assertTrue($role->hasPermissionTo('View:UserProfile'));
        $this->assertTrue($role->hasPermissionTo('Update:UserProfile'));
        $this->assertFalse($role->hasPermissionTo('ViewAny:Company'));
        $this->assertDatabaseMissing('permissions', ['name' => 'reviewer@example.com']);
        $this->assertDatabaseMissing('permissions', ['name' => (string) $existingAdmin->id]);

        // Existing admin received the role
        $this->assertTrue($existingAdmin->fresh()->hasRole($role));

        // New dashboard user created cleanly as active admin with assigned role
        $createdUser = User::where('email', 'reviewer@example.com')->first();
        $this->assertNotNull($createdUser);
        $this->assertSame('مراجع جديد', $createdUser->name);
        $this->assertNull($createdUser->phone);
        $this->assertSame('admin', $createdUser->user_type);
        $this->assertSame('active', $createdUser->status);
        $this->assertNotNull($createdUser->email_verified_at);
        $this->assertTrue($createdUser->hasRole($role));
        $this->assertTrue($createdUser->can('ViewAny:UserProfile'));
        $this->assertFalse($createdUser->can('ViewAny:Company'));

        // Newly created user can sign in with credentials and accesses ONLY permitted dashboard sections
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Secret123!', $createdUser->fresh()->password));
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->actingAs($createdUser->fresh(), 'web');

        $this->get('/admin')->assertOk();
        $this->get('/admin/user-profiles')->assertOk();
        $this->get('/admin/companies')->assertForbidden();
    }

    public function test_editing_and_viewing_role_can_sync_create_and_remove_users_safely(): void
    {
        $baseRole = Role::create(['name' => 'base_staff', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'companies_reviewer', 'guard_name' => 'web']);
        $role->syncPermissions(['ViewAny:Company']);

        $staffA = User::create([
            'name'      => 'موظف أ',
            'email'     => 'staff_a@example.com',
            'phone'     => '+201000000110',
            'user_type' => 'admin',
            'status'    => 'active',
            'password'  => bcrypt('password'),
        ]);
        $staffA->assignRole([$baseRole, $role]);

        $staffB = User::create([
            'name'      => 'موظف ب',
            'email'     => 'staff_b@example.com',
            'phone'     => '+201000000111',
            'user_type' => 'admin',
            'status'    => 'active',
            'password'  => bcrypt('password'),
        ]);

        // Duplicate email in EditRole new_users repeater is blocked even when matching user id == role id
        Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
            ->fillForm([
                'new_users' => [
                    [
                        'name'     => 'مكرر',
                        'email'    => $this->superAdmin->email,
                        'phone'    => null,
                        'password' => 'Secret123!',
                    ],
                ],
            ])
            ->call('save')
            ->assertHasFormErrors(['new_users.0.email']);

        // Edit role: replace staffA with staffB and add a new user inline
        Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
            ->fillForm([
                'assigned_user_ids' => [$staffB->id],
                'new_users'         => [
                    [
                        'name'     => 'موظف جديد من التعديل',
                        'email'    => 'staff_edited@example.com',
                        'phone'    => '+201000000112',
                        'password' => 'Secret123!',
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // staffA removed from companies_reviewer ONLY (keeps base_staff!)
        $this->assertFalse($staffA->fresh()->hasRole($role));
        $this->assertTrue($staffA->fresh()->hasRole($baseRole));
        $this->assertTrue($staffB->fresh()->hasRole($role));

        $editedNewUser = User::where('email', 'staff_edited@example.com')->firstOrFail();
        $this->assertTrue($editedNewUser->hasRole($role));
        $this->assertSame('admin', $editedNewUser->user_type);

        // ViewRole & UsersRelationManager: assign existing user, create new user, and remove user from role
        $this->get("/admin/shield/roles/{$role->id}")
            ->assertOk()
            ->assertSee('المستخدمون المعينون');

        Livewire::test(UsersRelationManager::class, [
            'ownerRecord' => $role,
            'pageClass'   => ViewRole::class,
        ])
            ->assertCanSeeTableRecords([$staffB, $editedNewUser])
            ->callTableAction('assignExistingUser', data: ['user_ids' => [$staffA->id]])
            ->assertHasNoTableActionErrors()
            ->callTableAction('createRoleUser', data: [
                'name'     => 'مستخدم من العرض',
                'email'    => 'from_view@example.com',
                'phone'    => null,
                'password' => 'Secret123!',
            ])
            ->assertHasNoTableActionErrors()
            ->callTableAction('removeFromRole', $staffB)
            ->assertHasNoTableActionErrors();

        $fromViewUser = User::where('email', 'from_view@example.com')->firstOrFail();
        $this->assertTrue($staffA->fresh()->hasRole($role));
        $this->assertTrue($fromViewUser->hasRole($role));
        $this->assertFalse($staffB->fresh()->hasRole($role));

        // ListRoles shows users count column cleanly
        Livewire::test(ListRoles::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$role]);
    }

    public function test_roles_with_unconfigured_or_empty_guard_name_do_not_crash_on_view_edit_or_list(): void
    {
        $sanctumRole = Role::create(['name' => 'api_role', 'guard_name' => 'medo']);
        $emptyGuardRole = Role::create(['name' => 'empty_guard_role', 'guard_name' => '']);

        $this->get('/admin/shield/roles')->assertOk()->assertSee('medo');
        $this->get("/admin/shield/roles/{$sanctumRole->id}")->assertOk()->assertSee('medo');
        $this->get("/admin/shield/roles/{$sanctumRole->id}/edit")->assertOk()->assertSee('medo');
        $this->get("/admin/shield/roles/{$emptyGuardRole->id}")->assertOk();
        $this->get("/admin/shield/roles/{$emptyGuardRole->id}/edit")->assertOk();

        // Arbitrary guard names like 'medo' are rejected on create
        Livewire::test(CreateRole::class)
            ->fillForm([
                'name'       => 'invalid_guard_role',
                'guard_name' => 'medo',
            ])
            ->call('create')
            ->assertHasFormErrors(['guard_name']);

        // Editing a legacy 'medo' role normalizes guard_name to 'web' and saves cleanly
        Livewire::test(EditRole::class, ['record' => $sanctumRole->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('web', $sanctumRole->fresh()->guard_name);

        $admin = User::create([
            'name'      => 'مستخدم حارس خاص',
            'email'     => 'guard_user@example.com',
            'phone'     => '+201000000199',
            'user_type' => 'admin',
            'status'    => 'active',
            'password'  => bcrypt('password'),
        ]);

        Livewire::test(UsersRelationManager::class, [
            'ownerRecord' => \App\Models\Role::findOrFail($emptyGuardRole->id),
            'pageClass'   => ViewRole::class,
        ])
            ->callTableAction('assignExistingUser', data: ['user_ids' => [$admin->id]])
            ->assertHasNoTableActionErrors()
            ->assertCanSeeTableRecords([$admin]);
    }
}
