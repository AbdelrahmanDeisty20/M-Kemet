<?php

namespace App\Filament\Resources\Roles\Concerns;

use App\Filament\Resources\Roles\RoleResource;
use App\Models\User;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

trait HandlesRoleUsers
{
    public Collection $permissions;

    /** @var array<int, int|string> */
    public array $assignedUserIds = [];

    /** @var array<int, array<string, mixed>> */
    public array $newUsers = [];

    /**
     * Separate permissions, existing assigned users, and newly created user payloads from Role form data.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function extractRolePermissionsAndUsers(array $data): array
    {
        $this->assignedUserIds = collect($data['assigned_user_ids'] ?? [])
            ->filter(fn (mixed $id): bool => filled($id))
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $this->newUsers = collect($data['new_users'] ?? [])
            ->filter(fn (mixed $item): bool => is_array($item) && filled($item['email'] ?? null))
            ->values()
            ->all();

        $excludedKeys = array_filter([
            'name',
            'guard_name',
            'select_all',
            'assigned_user_ids',
            'new_users',
            Utils::getTenantModelForeignKey(),
        ]);

        $this->permissions = collect($data)
            ->filter(fn (mixed $permission, string $key): bool => ! in_array($key, $excludedKeys, true))
            ->values()
            ->flatten()
            ->filter(fn (mixed $permission): bool => is_string($permission) && filled($permission))
            ->unique();

        if (Utils::isTenancyEnabled() && Arr::has($data, Utils::getTenantModelForeignKey()) && filled($data[Utils::getTenantModelForeignKey()])) {
            return Arr::only($data, ['name', 'guard_name', Utils::getTenantModelForeignKey()]);
        }

        return Arr::only($data, ['name', 'guard_name']);
    }

    /**
     * Persist permissions, existing user role assignments, and newly created dashboard users.
     */
    protected function syncRolePermissionsAndUsers(Role $role, string $guardName, bool $syncExistingAssignments): void
    {
        DB::transaction(function () use ($role, $guardName, $syncExistingAssignments): void {
            $permissionModels = collect();
            $this->permissions->each(function (string $permission) use ($permissionModels, $guardName): void {
                $permissionModels->push(Utils::getPermissionModel()::firstOrCreate([
                    'name'       => $permission,
                    'guard_name' => $guardName,
                ]));
            });

            $role->syncPermissions($permissionModels);

            if ($syncExistingAssignments) {
                $currentUserIds = $role->users()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
                $removedIds = array_diff($currentUserIds, $this->assignedUserIds);

                if ($removedIds !== []) {
                    User::whereIn('id', $removedIds)->get()->each(fn (User $user) => $user->removeRole($role));
                }
            }

            if ($this->assignedUserIds !== []) {
                User::whereIn('id', $this->assignedUserIds)->get()->each(function (User $user) use ($role): void {
                    if (! $user->hasRole($role)) {
                        $user->assignRole($role);
                    }
                });
            }

            foreach ($this->newUsers as $newUserData) {
                RoleResource::createDashboardUserForRole($newUserData, $role);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
