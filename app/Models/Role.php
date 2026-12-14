<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Support\Config;

class Role extends SpatieRole
{
    /**
     * Resolve assigned users safely even when a role has a blank or unconfigured guard_name.
     */
    public function users(): BelongsToMany
    {
        $guard = $this->attributes['guard_name'] ?? null;
        $model = filled($guard) ? getModelForGuard((string) $guard) : null;
        $model ??= config('auth.providers.users.model', User::class);

        return $this->morphedByMany(
            $model,
            'model',
            Config::modelHasRolesTable(),
            app(PermissionRegistrar::class)->pivotRole,
            Config::morphKey()
        );
    }
}
