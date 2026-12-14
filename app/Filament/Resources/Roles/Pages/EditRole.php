<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\Concerns\HandlesRoleUsers;
use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditRole extends EditRecord
{
    use HandlesRoleUsers;

    protected static string $resource = RoleResource::class;

    protected function getActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->extractRolePermissionsAndUsers($data);
    }

    protected function afterSave(): void
    {
        $guardName = filled($this->data['guard_name'] ?? null)
            ? (string) $this->data['guard_name']
            : Utils::getFilamentAuthGuard();

        $this->syncRolePermissionsAndUsers($this->record, $guardName, true);

        // Clear inline creation repeater and refresh assigned user chips after saving
        $this->data['new_users'] = [];
        $this->data['assigned_user_ids'] = $this->record->users()->pluck('users.id')->all();
    }
}
