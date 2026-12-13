<?php

namespace App\Filament\Resources\UserProfiles\Tables;

use App\Filament\Resources\UserProfiles\UserProfileResource;
use App\Models\UserProfile;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class UserProfilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'applications as candidate_applications_count' => fn (Builder $q) => $q->where('initiated_by', 'candidate'),
            ]))
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->columns([
                TextColumn::make('user.name')
                    ->label(fn () => __('admin.job_seeker'))
                    ->weight(FontWeight::Bold)
                    ->description(fn ($record) => $record->user?->phone ?: $record->user?->email)
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->whereHas('user', fn (Builder $q) => $q
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%"));
                    })
                    ->sortable(),
                TextColumn::make('profession.title')
                    ->label(fn () => __('admin.field_profession'))
                    ->badge()
                    ->color('info')
                    ->description(fn ($record) => $record->sub_specialization)
                    ->placeholder('-')
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->where('sub_specialization', 'like', "%{$search}%")
                            ->orWhereHas('profession', fn (Builder $q) => $q
                                ->where('title_ar', 'like', "%{$search}%")
                                ->orWhere('title_en', 'like', "%{$search}%"));
                    }),
                TextColumn::make('qualificationRelation.name')
                    ->label(fn () => __('admin.field_qualification'))
                    ->badge()
                    ->color('primary')
                    ->placeholder('-')
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->whereHas('qualificationRelation', fn (Builder $q) => $q
                            ->where('name_ar', 'like', "%{$search}%")
                            ->orWhere('name_en', 'like', "%{$search}%"));
                    }),
                TextColumn::make('experience_years')
                    ->label(fn () => __('admin.experience_years'))
                    ->numeric()
                    ->sortable()
                    ->suffix(fn () => __('admin.years_suffix')),
                TextColumn::make('expected_salary')
                    ->label(fn () => __('admin.expected_salary'))
                    ->numeric()
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(),
                IconColumn::make('willing_to_travel')
                    ->label(fn () => __('admin.willing_to_travel'))
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('candidate_applications_count')
                    ->label(fn () => __('admin.candidate_submitted_requests'))
                    ->state(fn (UserProfile $record): int => (int) ($record->candidate_applications_count ?? $record->applications()->where('initiated_by', 'candidate')->count()))
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(fn () => __('admin.profile_status'))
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
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(fn () => __('admin.status'))
                    ->options([
                        'approved' => __('admin.status_approved'),
                        'pending'  => __('admin.status_pending'),
                        'rejected' => __('admin.status_rejected'),
                    ]),
                SelectFilter::make('qualification_id')
                    ->label(fn () => __('admin.field_qualification'))
                    ->relationship('qualificationRelation', fn () => app()->getLocale() === 'en' ? 'name_en' : 'name_ar')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                    ->preload(),
                SelectFilter::make('profession_id')
                    ->label(fn () => __('admin.field_profession'))
                    ->relationship('profession', fn () => app()->getLocale() === 'en' ? 'title_en' : 'title_ar')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->title)
                    ->preload(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->label(fn () => __('admin.delete_candidate_action'))
                    ->modalHeading(fn () => __('admin.delete_candidate_heading'))
                    ->modalDescription(fn () => __('admin.delete_candidate_desc'))
                    ->successNotificationTitle(fn () => __('admin.candidate_deleted_success'))
                    ->using(function (UserProfile $record): bool {
                        UserProfileResource::deleteCandidateCompletely($record);

                        return true;
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalHeading(fn () => __('admin.delete_candidate_bulk_heading'))
                        ->modalDescription(fn () => __('admin.delete_candidate_bulk_desc'))
                        ->successNotificationTitle(fn () => __('admin.candidate_deleted_success'))
                        ->fetchSelectedRecords()
                        ->action(function (Collection $records, DeleteBulkAction $action): void {
                            $records->each(fn (UserProfile $record) => UserProfileResource::deleteCandidateCompletely($record));
                            $action->success();
                        }),
                ]),
            ]);
    }
}
