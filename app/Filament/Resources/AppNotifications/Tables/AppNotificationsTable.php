<?php

namespace App\Filament\Resources\AppNotifications\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AppNotificationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->columns([
                TextColumn::make('user.name')
                    ->label(fn () => __('admin.target_user'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->placeholder(fn () => __('admin.all_users_broadcast')),
                TextColumn::make('title')
                    ->label(fn () => app()->getLocale() === 'en' ? __('admin.title_en') : __('admin.title_ar'))
                    ->state(fn ($record) => app()->getLocale() === 'en'
                        ? ($record->title_en ?: $record->title_ar)
                        : ($record->title_ar ?: $record->title_en))
                    ->searchable(query: fn ($query, string $search) => $query
                        ->where('title_ar', 'like', "%{$search}%")
                        ->orWhere('title_en', 'like', "%{$search}%")),
                TextColumn::make('type')
                    ->label(fn () => __('admin.notification_type'))
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'general'                 => __('admin.notif_type_general'),
                        'contact_request'         => __('admin.notif_type_contact_request'),
                        'contact_request_update'  => __('admin.notif_type_contact_request_update'),
                        'profile_approved'        => __('admin.notif_type_profile_approved'),
                        'documents_rejected'      => __('admin.notif_type_documents_rejected'),
                        'documents_bulk_approval' => __('admin.notif_type_documents_bulk_approval'),
                        default                   => $state ?? '-',
                    })
                    ->sortable(),
                IconColumn::make('is_read')
                    ->label(fn () => __('admin.is_read'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(fn () => __('admin.created_at'))
                    ->since()
                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label(fn () => __('admin.target_user'))
                    ->relationship('user', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => ($record->name ?: $record->phone ?: $record->email ?: __('admin.user_fallback', ['id' => $record->id])) . ($record->email ? " ({$record->email})" : ''))
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_read')
                    ->label(fn () => __('admin.is_read')),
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
