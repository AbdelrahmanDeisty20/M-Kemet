<?php

namespace App\Filament\Resources\Companies\Tables;

use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Company;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CompaniesTable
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
                TextColumn::make('company_name')
                    ->label(fn () => __('admin.company'))
                    ->weight(FontWeight::Bold)
                    ->state(fn ($record) => $record->company_name ?? $record->user?->name ?? '-')
                    ->description(fn ($record) => collect([$record->industry, $record->city])->filter()->implode(' · ') ?: null)
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->where('company_name', 'like', "%{$search}%")
                            ->orWhere('industry', 'like', "%{$search}%")
                            ->orWhere('city', 'like', "%{$search}%")
                            ->orWhereHas('user', fn (Builder $q) => $q->where('name', 'like', "%{$search}%"));
                    })
                    ->sortable(),
                TextColumn::make('profession.title')
                    ->label(fn () => __('admin.field_profession'))
                    ->badge()
                    ->color('info')
                    ->placeholder('-')
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->whereHas('profession', fn (Builder $q) => $q
                            ->where('title_ar', 'like', "%{$search}%")
                            ->orWhere('title_en', 'like', "%{$search}%"));
                    }),
                TextColumn::make('salary')
                    ->label(fn () => __('admin.salary'))
                    ->numeric()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('age')
                    ->label(fn () => __('admin.age'))
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('country.name')
                    ->label(fn () => __('admin.field_country'))
                    ->placeholder('-')
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->whereHas('country', fn (Builder $q) => $q
                            ->where('name_ar', 'like', "%{$search}%")
                            ->orWhere('name_en', 'like', "%{$search}%"));
                    }),
                TextColumn::make('user.phone')
                    ->label(fn () => __('admin.phone') . ' / ' . __('admin.email'))
                    ->state(fn ($record) => $record->user?->phone ?: ($record->user?->email ?: '-'))
                    ->extraAttributes(['dir' => 'ltr'])
                    ->placeholder('-')
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->whereHas('user', fn (Builder $q) => $q
                            ->where('phone', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                    }),
                TextColumn::make('candidate_applications_count')
                    ->label(fn () => __('admin.candidate_submitted_requests'))
                    ->state(fn (Company $record): int => (int) ($record->candidate_applications_count ?? $record->applications()->where('initiated_by', 'candidate')->count()))
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('applications_count')
                    ->label(fn () => __('admin.applications_count'))
                    ->counts('applications')
                    ->badge()
                    ->color('success')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(fn () => __('admin.created_at'))
                    ->since()
                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('profession_id')
                    ->label(fn () => __('admin.field_profession'))
                    ->relationship('profession', fn () => app()->getLocale() === 'en' ? 'title_en' : 'title_ar')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->title)
                    ->preload(),
                SelectFilter::make('country_id')
                    ->label(fn () => __('admin.field_country'))
                    ->relationship('country', fn () => app()->getLocale() === 'en' ? 'name_en' : 'name_ar')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                    ->preload(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->using(function (Company $record): bool {
                        CompanyResource::deleteCompanyCompletely($record);

                        return true;
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->fetchSelectedRecords()
                        ->action(function (Collection $records, DeleteBulkAction $action): void {
                            $records->each(fn (Company $record) => CompanyResource::deleteCompanyCompletely($record));
                            $action->success();
                        }),
                ]),
            ])
            ->emptyStateHeading(fn () => __('admin.no_companies_heading'))
            ->emptyStateDescription(fn () => __('admin.no_companies_desc'))
            ->emptyStateIcon('heroicon-o-building-office');
    }
}
