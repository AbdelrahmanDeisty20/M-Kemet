<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Filament\Resources\Roles\RelationManagers\UsersRelationManager;
use App\Models\User;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Support\Utils;
use BezhanSalleh\FilamentShield\Traits\HasShieldFormComponents;
use BezhanSalleh\PluginEssentials\Concerns\Resource as Essentials;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Override;
use Spatie\Permission\Exceptions\GuardDoesNotMatch;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    use Essentials\BelongsToParent;
    use Essentials\BelongsToTenant;
    use Essentials\HasGlobalSearch;
    use Essentials\HasLabels;
    use Essentials\HasNavigation;
    use HasShieldFormComponents;

    protected static ?string $recordTitleAttribute = 'name';

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make()
                    ->schema([
                        Section::make()
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('filament-shield::filament-shield.field.name'))
                                    ->unique(
                                        ignoreRecord: true, /** @phpstan-ignore-next-line */
                                        modifyRuleUsing: fn (Unique $rule): Unique => Utils::isTenancyEnabled() ? $rule->where(Utils::getTenantModelForeignKey(), Filament::getTenant()?->id) : $rule
                                    )
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('guard_name')
                                    ->label(fn () => __('admin.role_guard_label'))
                                    ->default('web')
                                    ->readOnly()
                                    ->afterStateHydrated(function (TextInput $component, mixed $state, string $operation): void {
                                        if ($operation !== 'view' && $state !== 'web') {
                                            $component->state('web');
                                        }
                                    })
                                    ->in(['web'])
                                    ->dehydrateStateUsing(fn () => 'web')
                                    ->helperText(fn (?Role $record): string => ($record && $record->guard_name !== 'web')
                                        ? __('admin.role_guard_legacy_warning', ['current' => filled($record->guard_name) ? $record->guard_name : 'empty'])
                                        : __('admin.role_guard_helper'))
                                    ->required(),

                                Select::make(config('permission.column_names.team_foreign_key'))
                                    ->label(__('filament-shield::filament-shield.field.team'))
                                    ->placeholder(__('filament-shield::filament-shield.field.team.placeholder'))
                                    /** @phpstan-ignore-next-line */
                                    ->default(Filament::getTenant()?->id)
                                    ->options(fn (): array => in_array(Utils::getTenantModel(), [null, '', '0'], true) ? [] : Utils::getTenantModel()::pluck('name', 'id')->toArray())
                                    ->visible(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled())
                                    ->dehydrated(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled()),
                                static::getSelectAllFormComponent(),
                            ])
                            ->columns([
                                'sm' => 2,
                                'lg' => 3,
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make(fn () => __('admin.sec_role_users'))
                    ->description(fn () => __('admin.sec_role_users_desc'))
                    ->icon('heroicon-o-users')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('assigned_user_ids')
                            ->label(fn () => __('admin.assign_existing_users'))
                            ->placeholder(fn () => __('admin.assign_existing_users_placeholder'))
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->options(fn (?Role $record): array => static::getAssignableUserOptions($record))
                            ->afterStateHydrated(function (Select $component, ?Role $record): void {
                                if ($record) {
                                    $component->state(static::getRoleUserIds($record));
                                }
                            })
                            ->helperText(fn () => __('admin.assign_existing_users_helper')),

                        Repeater::make('new_users')
                            ->label(fn () => __('admin.create_users_for_role'))
                            ->addActionLabel(fn () => __('admin.add_new_user_to_role'))
                            ->defaultItems(0)
                            ->collapsible()
                            ->visible(fn (string $operation): bool => in_array($operation, ['create', 'edit'], true))
                            ->itemLabel(fn (array $state): ?string => filled($state['name'] ?? null)
                                ? $state['name'] . (filled($state['email'] ?? null) ? " ({$state['email']})" : '')
                                : ($state['email'] ?? null))
                            ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                            ->schema(static::dashboardUserFormSchema(distinctInRepeater: true)),
                    ]),

                static::getShieldFormComponents(),
            ]);
    }

    /**
     * Hydrate assigned permission checkboxes without throwing GuardDoesNotMatch on legacy empty/custom guard roles.
     */
    public static function setPermissionStateForRecordPermissions(\Filament\Schemas\Components\Component $component, string $operation, array $permissions, ?Model $record): void
    {
        if (! in_array($operation, ['edit', 'view'], true) || blank($record)) {
            return;
        }

        if ($component->isVisible() && $permissions !== []) {
            $assigned = $record->permissions->pluck('name')->all();

            $component->state(
                collect($permissions)
                    ->filter(function ($value, $key) use ($record, $assigned): bool {
                        if (in_array($key, $assigned, true)) {
                            return true;
                        }

                        try {
                            return $record->checkPermissionTo($key);
                        } catch (GuardDoesNotMatch) {
                            return false;
                        }
                    })
                    ->keys()
                    ->toArray()
            );
        }
    }

    /**
     * Query user IDs assigned to a role directly via pivot table (guard-agnostic).
     *
     * @return array<int, int>
     */
    public static function getRoleUserIds(Role $role): array
    {
        $table = config('permission.table_names.model_has_roles', 'model_has_roles');
        $rolePivotKey = config('permission.column_names.role_pivot_key') ?: 'role_id';
        $morphKey = config('permission.column_names.model_morph_key', 'model_id');

        return DB::table($table)
            ->where($rolePivotKey, $role->getKey())
            ->where('model_type', (new User())->getMorphClass())
            ->pluck($morphKey)
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Assign a role to users, falling back cleanly when a legacy role uses an unconfigured guard.
     *
     * @param  iterable<int, User>  $users
     */
    public static function assignUsersToRole(Role $role, iterable $users): void
    {
        foreach ($users as $user) {
            if ($role->guard_name === Utils::getFilamentAuthGuard()) {
                if (! $user->hasRole($role)) {
                    $user->assignRole($role);
                }

                continue;
            }

            $role->users()->syncWithoutDetaching([$user->getKey()]);
        }
    }

    public static function removeUserFromRole(Role $role, User $user): void
    {
        if ($role->guard_name === Utils::getFilamentAuthGuard()) {
            $user->removeRole($role);

            return;
        }

        $role->users()->detach($user->getKey());
    }

    /**
     * Build searchable options for existing dashboard users (plus anyone already holding this role).
     *
     * @return array<int, string>
     */
    public static function getAssignableUserOptions(?Role $record = null, array $excludeIds = []): array
    {
        $assignedIds = $record ? static::getRoleUserIds($record) : [];

        return User::query()
            ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->where(function ($query) use ($assignedIds): void {
                $query->where('user_type', 'admin')
                    ->orWhereHas('roles');

                if ($assignedIds !== []) {
                    $query->orWhereIn('id', $assignedIds);
                }
            })
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (User $user): array => [$user->id => static::formatUserOptionLabel($user)])
            ->all();
    }

    public static function formatUserOptionLabel(User $user): string
    {
        $identity = $user->email ?: ($user->phone ?: "#{$user->id}");

        return filled($user->name) ? "{$user->name} ({$identity})" : $identity;
    }

    /**
     * Shared form schema for creating a new dashboard admin user attached to a role.
     *
     * @return array<int, \Filament\Schemas\Components\Component>
     */
    public static function dashboardUserFormSchema(bool $distinctInRepeater = false): array
    {
        $email = TextInput::make('email')
            ->label(fn () => __('admin.email'))
            ->email()
            ->required()
            ->unique(User::class, 'email', ignoreRecord: false)
            ->maxLength(255);

        $phone = TextInput::make('phone')
            ->label(fn () => __('admin.phone_optional'))
            ->tel()
            ->nullable()
            ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : null)
            ->unique(User::class, 'phone', ignoreRecord: false)
            ->maxLength(20);

        if ($distinctInRepeater) {
            $email->distinct();
            $phone->distinct();
        }

        return [
            TextInput::make('name')
                ->label(fn () => __('admin.full_name'))
                ->required()
                ->maxLength(255),
            $email,
            $phone,
            TextInput::make('password')
                ->label(fn () => __('admin.password'))
                ->password()
                ->revealable()
                ->required()
                ->minLength(6)
                ->maxLength(255),
        ];
    }

    /**
     * Create an active dashboard admin user and assign the given role.
     *
     * @param  array<string, mixed>  $data
     */
    public static function createDashboardUserForRole(array $data, Role $role): User
    {
        $user = new User([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => filled($data['phone'] ?? null) ? $data['phone'] : null,
            'user_type' => 'admin',
            'status'    => 'active',
            'is_notify' => true,
            'password'  => $data['password'],
        ]);
        $user->email_verified_at = now();
        $user->save();

        static::assignUsersToRole($role, [$user]);

        return $user;
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->weight(FontWeight::Medium)
                    ->label(__('filament-shield::filament-shield.column.name'))
                    ->formatStateUsing(fn (string $state): string => Str::headline($state))
                    ->searchable(),
                TextColumn::make('guard_name')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'web' ? 'info' : 'danger')
                    ->label(fn () => __('admin.role_guard_label')),
                TextColumn::make('team.name')
                    ->default('Global')
                    ->badge()
                    ->color(fn (mixed $state): string => str($state)->contains('Global') ? 'gray' : 'primary')
                    ->label(__('filament-shield::filament-shield.column.team'))
                    ->searchable()
                    ->visible(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled()),
                TextColumn::make('permissions_count')
                    ->badge()
                    ->label(__('filament-shield::filament-shield.column.permissions'))
                    ->counts('permissions')
                    ->color('primary'),
                TextColumn::make('users_count')
                    ->badge()
                    ->label(fn () => __('admin.role_assigned_users_count'))
                    ->state(fn (Role $record): int => count(static::getRoleUserIds($record)))
                    ->color('info'),
                TextColumn::make('updated_at')
                    ->label(__('filament-shield::filament-shield.column.updated_at'))
                    ->dateTime(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    #[Override]
    public static function getRelations(): array
    {
        return [
            UsersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view'   => ViewRole::route('/{record}'),
            'edit'   => EditRole::route('/{record}/edit'),
        ];
    }

    #[Override]
    public static function getModel(): string
    {
        return Utils::getRoleModel();
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return Utils::getResourceSlug();
    }

    public static function getCluster(): ?string
    {
        return Utils::getResourceCluster();
    }

    public static function getEssentialsPlugin(): ?FilamentShieldPlugin
    {
        return FilamentShieldPlugin::get();
    }
}
