<?php

namespace App\Filament\Resources\Documents\Tables;

use App\Filament\Resources\Documents\DocumentResource;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class DocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->columns([
                TextColumn::make('name')
                    ->label(fn () => __('admin.job_seeker'))
                    ->default(fn ($record) => $record->phone ?? '-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(fn () => __('admin.phone'))
                    ->extraAttributes(['dir' => 'ltr'])
                    ->searchable()
                    ->sortable(),
                TextColumn::make('approval_summary')
                    ->label(fn () => __('admin.approval_summary'))
                    ->badge()
                    ->state(function ($record): string {
                        $profileStatus = $record->candidateProfile?->status;
                        if ($profileStatus === 'approved') {
                            return 'approved_active';
                        }
                        if ($profileStatus === 'rejected') {
                            return 'rejected';
                        }

                        $total = $record->documents->count();
                        $hasVideo = $record->video !== null;
                        if ($total === 0 && !$hasVideo) {
                            return 'none';
                        }

                        $approvedDocs = $record->documents->where('is_approved', true)->count();
                        $videoApproved = $record->video?->status === 'approved';

                        if ($approvedDocs === $total && (!$hasVideo || $videoApproved)) {
                            return 'approved';
                        }
                        if ($approvedDocs === 0 && (!$hasVideo || $record->video?->status === 'rejected')) {
                            return 'not_approved';
                        }

                        return "partial:{$approvedDocs}:{$total}";
                    })
                    ->formatStateUsing(function (string $state): string {
                        if ($state === 'approved_active') {
                            return __('admin.all_approved_active');
                        }
                        if ($state === 'rejected') {
                            return __('admin.status_rejected');
                        }
                        if ($state === 'none') {
                            return __('admin.no_documents');
                        }
                        if ($state === 'approved') {
                            return __('admin.all_approved');
                        }
                        if ($state === 'not_approved') {
                            return __('admin.not_approved');
                        }
                        if (str_starts_with($state, 'partial:')) {
                            [, $done, $total] = explode(':', $state);

                            return __('admin.partial_review') . " ({$done}/{$total})";
                        }

                        return $state;
                    })
                    ->color(function (string $state): string {
                        if (in_array($state, ['approved_active', 'approved'], true)) {
                            return 'success';
                        }
                        if (in_array($state, ['rejected', 'not_approved'], true)) {
                            return 'danger';
                        }

                        return 'warning';
                    }),
                TextColumn::make('created_at')
                    ->label(fn () => __('admin.created_at'))
                    ->since()
                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->label(fn () => __('admin.delete_documents'))
                    ->modalHeading(fn () => __('admin.delete_docs_heading'))
                    ->modalDescription(fn () => __('admin.delete_docs_desc'))
                    ->action(function (User $record) {
                        DocumentResource::deleteUserDocuments($record);

                        Notification::make()
                            ->title(__('admin.delete_docs_success'))
                            ->body(__('admin.delete_docs_success_body'))
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(fn () => __('admin.delete_documents'))
                        ->modalHeading(fn () => __('admin.delete_docs_bulk_heading'))
                        ->modalDescription(fn () => __('admin.delete_docs_bulk_desc'))
                        ->action(function (Collection $records) {
                            foreach ($records as $record) {
                                DocumentResource::deleteUserDocuments($record);
                            }

                            Notification::make()
                                ->title(__('admin.delete_docs_success'))
                                ->body(__('admin.delete_docs_success_body'))
                                ->success()
                                ->send();
                        }),
                ]),
            ]);
    }
}
