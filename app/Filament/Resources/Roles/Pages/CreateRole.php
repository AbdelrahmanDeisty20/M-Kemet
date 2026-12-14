<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\Concerns\HandlesRoleUsers;
use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateRole extends CreateRecord
{
    use HandlesRoleUsers;

    protected static string $resource = RoleResource::class;

    #[Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->extractRolePermissionsAndUsers($data);
    }

    protected function afterCreate(): void
    {
        $guardName = filled($this->data['guard_name'] ?? null)
            ? (string) $this->data['guard_name']
            : Utils::getFilamentAuthGuard();

        $this->syncRolePermissionsAndUsers($this->record, $guardName, false);
    }
}
