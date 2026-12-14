<?php

namespace App\Filament\Resources\Roles\RelationManagers;

use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static bool $isLazy = false;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.role_assigned_users_count');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $pageClass === ViewRole::class;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn () => __('admin.role_assigned_users_count'))
            ->description(fn () => __('admin.sec_role_users_desc'))
            ->emptyStateHeading(fn () => __('admin.no_role_users_heading'))
            ->columns([
                TextColumn::make('name')
                    ->label(fn () => __('admin.full_name'))
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('email')
                    ->label(fn () => __('admin.email'))
                    ->copyable()
                    ->extraAttributes(['dir' => 'ltr'])
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('phone')
                    ->label(fn () => __('admin.phone'))
                    ->copyable()
                    ->extraAttributes(['dir' => 'ltr'])
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label(fn () => __('admin.account_status'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'active'    => 'success',
                        'pending'   => 'warning',
                        'suspended' => 'danger',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'active'    => __('admin.status_active'),
                        'pending'   => __('admin.status_pending'),
                        'suspended' => __('admin.status_suspended'),
                        default     => $state ?? '-',
                    }),
            ])
            ->headerActions([
                Action::make('assignExistingUser')
                    ->label(fn () => __('admin.assign_existing_user_action'))
                    ->icon('heroicon-m-user-plus')
                    ->color('gray')
                    ->outlined()
                    ->visible(fn (): bool => auth()->user()?->can('update', $this->getOwnerRecord()) ?? false)
                    ->schema([
                        Select::make('user_ids')
                            ->label(fn () => __('admin.assign_existing_users'))
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->required()
                            ->options(function (): array {
                                /** @var Role $role */
                                $role = $this->getOwnerRecord();
                                $alreadyAssigned = $role->users()->pluck('users.id')->all();

                                return RoleResource::getAssignableUserOptions($role, $alreadyAssigned);
                            }),
                    ])
                    ->action(function (array $data): void {
                        /** @var Role $role */
                        $role = $this->getOwnerRecord();
                        $users = User::whereIn('id', $data['user_ids'] ?? [])->get();

                        foreach ($users as $user) {
                            if (! $user->hasRole($role)) {
                                $user->assignRole($role);
                            }
                        }

                        app(PermissionRegistrar::class)->forgetCachedPermissions();

                        Notification::make()
                            ->title(__('admin.role_users_assigned_msg'))
                            ->success()
                            ->send();
                    }),

                Action::make('createRoleUser')
                    ->label(fn () => __('admin.add_new_user_to_role'))
                    ->icon('heroicon-m-plus')
                    ->color('primary')
                    ->visible(fn (): bool => auth()->user()?->can('update', $this->getOwnerRecord()) ?? false)
                    ->schema(RoleResource::dashboardUserFormSchema())
                    ->action(function (array $data): void {
                        /** @var Role $role */
                        $role = $this->getOwnerRecord();

                        RoleResource::createDashboardUserForRole($data, $role);
                        app(PermissionRegistrar::class)->forgetCachedPermissions();

                        Notification::make()
                            ->title(__('admin.role_user_created_msg'))
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('removeFromRole')
                    ->label(fn () => __('admin.remove_from_role_action'))
                    ->icon('heroicon-m-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => auth()->user()?->can('update', $this->getOwnerRecord()) ?? false)
                    ->action(function (User $record): void {
                        /** @var Role $role */
                        $role = $this->getOwnerRecord();
                        $record->removeRole($role);
                        app(PermissionRegistrar::class)->forgetCachedPermissions();

                        Notification::make()
                            ->title(__('admin.role_user_removed_msg'))
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
