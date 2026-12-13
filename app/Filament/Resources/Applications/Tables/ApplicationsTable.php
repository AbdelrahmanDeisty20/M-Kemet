<?php

namespace App\Filament\Resources\Applications\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->columns([
                TextColumn::make('code')
                    ->label(fn () => __('admin.request_code'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('warning')
                    ->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('company.company_name')
                    ->label(fn () => __('admin.company'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('primary'),
                TextColumn::make('candidateProfile.user.name')
                    ->label(fn () => __('admin.job_seeker'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),
                TextColumn::make('initiated_by')
                    ->label(fn () => __('admin.initiated_by'))
                    ->badge()
                    ->default('company')
                    ->color(fn (?string $state): string => $state === 'candidate' ? 'info' : 'primary')
                    ->formatStateUsing(fn (?string $state): string => $state === 'candidate'
                        ? __('admin.initiated_by_candidate')
                        : __('admin.initiated_by_company')),
                TextColumn::make('status')
                    ->label(fn () => __('admin.request_status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'accepted'  => 'success',
                        'pending'   => 'warning',
                        'rejected'  => 'danger',
                        'completed' => 'info',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'accepted'  => __('admin.status_accepted'),
                        'pending'   => __('admin.status_waiting'),
                        'rejected'  => __('admin.status_rejected'),
                        'completed' => __('admin.status_completed'),
                        default     => $state,
                    }),
                TextColumn::make('notes')
                    ->label(fn () => __('admin.notes'))
                    ->limit(40)
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(fn () => __('admin.request_date'))
                    ->since()
                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(fn () => __('admin.status'))
                    ->options([
                        'pending'   => __('admin.status_waiting'),
                        'accepted'  => __('admin.status_accepted'),
                        'rejected'  => __('admin.status_rejected'),
                        'completed' => __('admin.status_completed'),
                    ]),
                SelectFilter::make('initiated_by')
                    ->label(fn () => __('admin.initiated_by'))
                    ->options([
                        'company'   => __('admin.initiated_by_company'),
                        'candidate' => __('admin.initiated_by_candidate'),
                    ]),
                SelectFilter::make('company_id')
                    ->label(fn () => __('admin.company'))
                    ->relationship('company', 'company_name'),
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
