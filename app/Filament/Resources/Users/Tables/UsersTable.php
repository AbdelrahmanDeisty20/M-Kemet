<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->columns([
                TextColumn::make('name')
                    ->label(fn () => __('admin.name_or_company'))
                    ->weight(FontWeight::Bold)
                    ->state(function (User $record): string {
                        if ($record->user_type === 'company') {
                            return $record->company?->company_name ?? $record->name ?? '-';
                        }

                        return $record->name ?? '-';
                    })
                    ->description(fn (User $record) => $record->email)
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhereHas('company', fn (Builder $q) => $q->where('company_name', 'like', "%{$search}%"));
                    })
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(fn () => __('admin.phone'))
                    ->extraAttributes(['dir' => 'ltr'])
                    ->searchable(),
                TextColumn::make('user_type')
                    ->label(fn () => __('admin.user_type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'admin'     => __('admin.type_admin'),
                        'company'   => __('admin.type_company'),
                        'candidate' => __('admin.type_candidate'),
                        default     => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'admin'     => 'danger',
                        'company'   => 'warning',
                        'candidate' => 'success',
                        default     => 'gray',
                    }),
                TextColumn::make('roles.name')
                    ->label(fn () => __('admin.roles'))
                    ->badge()
                    ->color('info'),
                TextColumn::make('status')
                    ->label(fn () => __('admin.account_status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active'    => __('admin.status_active'),
                        'pending'   => __('admin.status_pending'),
                        'suspended' => __('admin.status_suspended'),
                        default     => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'active'    => 'success',
                        'pending'   => 'warning',
                        'suspended' => 'danger',
                        default     => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label(fn () => __('admin.created_at'))
                    ->since()
                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('user_type')
                    ->label(fn () => __('admin.user_type'))
                    ->options([
                        'admin'     => __('admin.type_admin'),
                        'company'   => __('admin.type_company'),
                        'candidate' => __('admin.type_candidate'),
                    ]),
                SelectFilter::make('status')
                    ->label(fn () => __('admin.account_status'))
                    ->options([
                        'active'    => __('admin.status_active'),
                        'pending'   => __('admin.status_pending'),
                        'suspended' => __('admin.status_suspended'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
