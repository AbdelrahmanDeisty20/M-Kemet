<?php

namespace App\Filament\Resources\Videos\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class VideosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->columns([
                TextColumn::make('user.name')
                    ->label(fn () => __('admin.job_seeker'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.phone')
                    ->label(fn () => __('admin.phone'))
                    ->extraAttributes(['dir' => 'ltr'])
                    ->searchable(),
                TextColumn::make('status')
                    ->label(fn () => __('admin.video_status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending'  => 'warning',
                        'rejected' => 'danger',
                        default    => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'approved' => __('admin.status_approved'),
                        'pending'  => __('admin.status_pending'),
                        'rejected' => __('admin.status_rejected'),
                        default    => $state,
                    }),
                TextColumn::make('created_at')
                    ->label(fn () => __('admin.created_at'))
                    ->since()
                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(fn () => __('admin.video_status'))
                    ->options([
                        'pending'  => __('admin.status_pending'),
                        'approved' => __('admin.status_approved'),
                        'rejected' => __('admin.status_rejected'),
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
